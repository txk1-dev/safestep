"""SafeStep device agent.

Sends a heartbeat to the dashboard every few seconds and applies the settings
returned in the response (currently: voice announcement ON/OFF).

- Runs on the Raspberry Pi host next to alarm_player.py. Standard library only.
- The server is always the source of truth. The latest values are stored in a
  local JSON file (atomic write), so the Pi keeps working after a network
  outage or a reboot.
- This agent never touches detection (safestep_run.py). If it fails, detection
  and event recording continue as before.
"""
import json
import os
import subprocess
import sys
import time
import urllib.error
import urllib.request

AGENT_VERSION = "1.1"
INTERVAL_SEC = int(os.environ.get("SAFESTEP_AGENT_INTERVAL", "15"))
TIMEOUT_SEC = 5

DEVICE_NAME = os.environ.get("SAFESTEP_DEVICE", "pi-01")
TOKEN = os.environ.get("SAFESTEP_DEVICE_TOKEN", "")
SETTINGS_PATH = os.environ.get(
    "SAFESTEP_SETTINGS_PATH",
    os.path.expanduser("~/.config/safestep/device_settings.json"),
)


def heartbeat_url():
    url = os.environ.get("SAFESTEP_HEARTBEAT_URL", "")
    if url:
        return url
    base = os.environ.get("SAFESTEP_URL", "")
    if base.endswith("/event.php"):
        return base[: -len("/event.php")] + "/device/heartbeat.php"
    return ""


def load_local():
    """Return (announce_enabled, version). Missing or broken file -> ON, version 0 (safe side)."""
    try:
        with open(SETTINGS_PATH, "r", encoding="utf-8") as f:
            d = json.load(f)
        a, v = d.get("announce_enabled"), d.get("version")
        if isinstance(a, bool) and isinstance(v, int) and not isinstance(v, bool) and v >= 0:
            return a, v
    except (OSError, ValueError, AttributeError):
        pass
    return True, 0


def save_local(announce, version):
    """Atomic write: temp file + fsync + rename."""
    os.makedirs(os.path.dirname(SETTINGS_PATH), exist_ok=True)
    tmp = SETTINGS_PATH + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump({"announce_enabled": announce, "version": version}, f)
        f.flush()
        os.fsync(f.fileno())
    os.replace(tmp, SETTINGS_PATH)


def process_running(pattern):
    try:
        r = subprocess.run(["pgrep", "-f", pattern], capture_output=True, timeout=5)
        return r.returncode == 0
    except (OSError, subprocess.SubprocessError):
        return False


def send_heartbeat(url, announce, version):
    payload = {
        "device_name": DEVICE_NAME,
        "detection_running": process_running("safestep_run.py"),
        "player_running": process_running("alarm_player.py"),
        "applied_announce": announce,
        "applied_version": version,
        "agent_version": AGENT_VERSION,
        # The device's own clock, so the dashboard can show (and warn about) clock drift.
        "device_epoch": int(time.time()),
    }
    req = urllib.request.Request(
        url,
        data=json.dumps(payload).encode("utf-8"),
        method="POST",
        headers={"Content-Type": "application/json", "X-Device-Token": TOKEN},
    )
    with urllib.request.urlopen(req, timeout=TIMEOUT_SEC) as res:
        body = json.load(res)
    a, v = body.get("announce_enabled"), body.get("version")
    if not (isinstance(a, bool) and isinstance(v, int) and not isinstance(v, bool)):
        raise ValueError("bad response")
    return a, v


def main():
    url = heartbeat_url()
    if not url or not TOKEN:
        print("SafeStep agent: SAFESTEP_URL / SAFESTEP_DEVICE_TOKEN is not set")
        sys.exit(1)

    print(f"SafeStep agent {AGENT_VERSION} started: device={DEVICE_NAME} interval={INTERVAL_SEC}s", flush=True)
    last_state = None  # log only when the state changes (no log flood during outages)

    while True:
        try:
            announce, version = load_local()
            srv_announce, srv_version = send_heartbeat(url, announce, version)
            if (srv_announce, srv_version) != (announce, version):
                save_local(srv_announce, srv_version)  # server wins, even if its version is lower
                print(f"SafeStep agent: settings applied announce={srv_announce} v{srv_version}", flush=True)
            state = "dashboard reachable"
        except urllib.error.HTTPError as e:
            state = f"problem (HTTP {e.code})"
        except Exception as e:  # never let the agent die
            state = f"problem ({type(e).__name__})"
        if state != last_state:
            print(f"SafeStep agent: {state}", flush=True)
            last_state = state
        time.sleep(INTERVAL_SEC)


if __name__ == "__main__":
    main()
