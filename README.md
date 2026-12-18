<div align="center">

# SafeStep AI

### Wrong-way stair traffic detection and audible warning

**Raspberry Pi + Ultralytics YOLO + PHP dashboard**

An experimental prototype that detects stairway crossings, warns locally for wrong-way movement, and records event metadata.

[![License](https://img.shields.io/github/license/txk1-dev/safestep?style=for-the-badge&label=LICENSE&color=2563EB)](LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/txk1-dev/safestep/main?style=for-the-badge&label=UPDATED&color=0F766E)](https://github.com/txk1-dev/safestep/commits/main)
[![Open issues](https://img.shields.io/github/issues/txk1-dev/safestep?style=for-the-badge&label=ISSUES&color=EA580C)](https://github.com/txk1-dev/safestep/issues)

[**Get started**](#installation) · [**Architecture**](#system-architecture) · [**Configuration**](#configuration) · [日本語](README.ja.md)

</div>

<table>
  <tr>
    <td align="center"><b>Detect</b><br/>YOLO tracking</td>
    <td align="center"><b>Decide</b><br/>Virtual-line direction</td>
    <td align="center"><b>Warn</b><br/>Local audio</td>
    <td align="center"><b>Record</b><br/>Queue + MariaDB</td>
  </tr>
</table>

> [!WARNING]
> **Experimental project — not a certified safety system.** Detection accuracy and safety are not guaranteed. Do not use SafeStep AI as a replacement for safety equipment, signage, or staff supervision.

---

<a name="contents"></a>

## Navigation

| Start here | Understand the system | Deploy and operate |
| :--- | :--- | :--- |
| [Overview](#overview) · [Features](#features) | [Architecture](#system-architecture) · [Tech stack](#tech-stack) | [Installation](#installation) · [Usage](#usage) |
| [Screenshots and demo](#screenshots-and-demo) · [Project structure](#project-structure) | [Configuration](#configuration) · [Evaluation](#evaluation-and-limitations) | [Privacy](#privacy-and-operations) · [Licenses](#license-and-third-party-licenses) · [Credits](#credits-and-project-documents) |

<a name="overview"></a>

## Overview

SafeStep AI explores how to make movement against a designated stairway direction more noticeable. A Raspberry Pi detects and tracks people crossing a virtual line, plays a local audio warning for a crossing against the configured direction, and sends event metadata to a separate web dashboard.

| Area | Behavior |
| :--- | :--- |
| **Detection** | Ultralytics YOLO detects and tracks people; a virtual line is used to infer crossing direction. |
| **Warning** | A local audio player plays an alert when the crossing is classified as wrong-way. |
| **Event recording** | The client sends event metadata to a PHP API, which stores it in MariaDB. Video frames are not sent to the event API. |
| **Evaluation** | This repository does not report verified accuracy or performance measurements. Real installation conditions must be tested. |

<a name="screenshots-and-demo"></a>

## Screenshots and Demo

No application screenshots or demo recordings are currently included in the repository. The system architecture is shown below; a source diagram is also available at [`docs/class_diagram.png`](docs/class_diagram.png).

<a name="features"></a>

## Features

<table>
  <tr>
    <td width="33%" valign="top">
      <b>🎯 Direction detection</b><br/>
      Track people with Ultralytics YOLO and infer <code>UP</code> or <code>DOWN</code> crossings from a virtual line.
    </td>
    <td width="33%" valign="top">
      <b>🔊 Local warning</b><br/>
      Compare each crossing with the configured normal direction and play audio for wrong-way events.
    </td>
    <td width="33%" valign="top">
      <b>📦 Reliable delivery</b><br/>
      Queue event metadata on the detection device and retry delivery when the dashboard is unavailable.
    </td>
  </tr>
  <tr>
    <td valign="top">
      <b>📊 Event dashboard</b><br/>
      Review total and per-device counts, reverse-event rates, recent events, and hourly summaries.
    </td>
    <td valign="top">
      <b>🛠️ Optional device management</b><br/>
      Register devices and monitor heartbeat status when a device token is configured.
    </td>
    <td valign="top">
      <b>📅 Usage reports</b><br/>
      Filter reports by device, time of day, and date range.
    </td>
  </tr>
</table>

### Detection and event flow

```mermaid
flowchart LR
    A["Camera frame"] --> B["YOLO detect + track"]
    B --> C["Virtual-line position"]
    C --> D{"Side changed?"}
    D -->|Yes| E["UP / DOWN crossing"]
    E --> F{"Opposite to normal?"}
    F -->|Yes| G["Trigger local audio"]
    E --> H["Queue event metadata"]
    H --> I["PHP API"]
    I --> J[("MariaDB")]
    F -->|No| H
```

1. The detection process captures camera frames and tracks people.
2. The center Y coordinate of each bounding box is compared with `LINE_Y` and `MARGIN` to determine which side of the virtual line the track occupies.
3. A change of side creates an `UP` or `DOWN` crossing event.
4. A crossing opposite to `NORMAL_DIRECTION` triggers local audio playback.
5. The client queues the device name, detection time, track ID, direction, and reverse flag.
6. The API validates the event and writes it to MariaDB.
7. An authenticated user reviews events and reports in the dashboard.

<a name="system-architecture"></a>

## System Architecture

```mermaid
flowchart LR
    subgraph EDGE["Detection device / Raspberry Pi"]
        CAM["Camera"] --> YOLO["Ultralytics YOLO<br/>Detection and tracking"]
        YOLO --> LINE["Virtual-line crossing"]
        LINE -->|Wrong-way| TRIGGER["Local trigger file"]
        TRIGGER --> PLAYER["Host audio player / aplay"]
        PLAYER --> SPEAKER["Speaker"]
        LINE --> CLIENT["Event client"]
        CLIENT --> QUEUE["Local event queue"]
        AGENT["Optional device agent"]
    end

    subgraph SERVER["Dashboard / Docker Compose"]
        WEB["PHP / Apache<br/>Event, device, and dashboard APIs"]
        WEB --> DB[("MariaDB")]
        BROWSER["Authenticated browser"] --> WEB
    end

    QUEUE -->|HTTP POST / JSON / API key| WEB
    AGENT -->|Heartbeat| WEB
    WEB -->|Settings response| AGENT
```

The detection device and dashboard can run on separate devices. The event client sends metadata, not video. The optional device agent sends heartbeat and retrieves settings when a device token is configured; detection does not depend on that agent. Web and database services run as separate Docker Compose services.

<a name="tech-stack"></a>

## Tech Stack

<p align="center">
  <img src="https://skillicons.dev/icons?i=python,php,docker,linux" alt="Python, PHP, Docker, and Linux" />
</p>

| Area | Technology |
| :--- | :--- |
| **Detection device** | Raspberry Pi 5, Raspberry Pi OS 64-bit / ARM64 |
| **Detection** | Python, Ultralytics YOLO; OpenCV is used by the camera test utility |
| **Audio** | `aplay` and a host-side Python player |
| **Web application** | PHP 8.3, Apache, PDO MySQL |
| **Dashboard charts** | Chart.js 4.4.8, loaded from jsDelivr |
| **Database** | MariaDB 11.4 |
| **Deployment** | Docker Engine and Docker Compose |

The model files use the NCNN format, so the AI runtime needs the `ncnn` package to load them through Ultralytics. The separate `model_ncnn.py` helper also imports NCNN and PyTorch but is not the default entry point. On pi-2, the locally built `safestep-ai-ncnn:1.0.20261020` image was verified to import NCNN and initialize the model; camera inference still needs to be checked during the active window. PHP dependencies are not managed with Composer. See [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) for package versions and license evidence.

<a name="installation"></a>

## Installation

### 1 · Dashboard device

Prepare Raspberry Pi OS 64-bit / ARM64, Docker Engine, and the Docker Compose plugin. The detailed configuration, database migration, backup, and recovery instructions are in [`host/README.md`](host/README.md).

```bash
cd host
cp .env.example .env
# Replace the placeholder credentials and API key in .env.
# Create private/config.php as described in host/README.md.
docker compose up -d --build
```

Set separate strong values for `DB_PASSWORD` and `DB_ROOT_PASSWORD`, set an `APP_USERNAME` and password hash, and configure `API_KEY`. Do not commit `.env` or credentials. After startup, open `http://<dashboard-device-IP>:8080/`.

### 2 · Detection device

Copy the required detection files from `pi/` — including `start_safestep.sh`, `safestep_run.py`, and the YOLO model — into `$HOME/SafeStepAI`, with `safestep_run.py` directly in that directory. Set `DASHBOARD_HOST` in the startup script to the dashboard's address. Confirm camera and speaker access, configure the API key, and calibrate the line settings for the camera view.

The script prompts for an API key on first interactive launch and can save it under `$HOME/.config/safestep/`. A device token is optional; without it, detection and event delivery still run, but remote device monitoring and settings are disabled.

<a name="usage"></a>

## Usage

| Step | Command or action |
| :--- | :--- |
| Start dashboard | `cd host && docker compose up -d` |
| Inspect dashboard | `docker compose ps` and `docker compose logs` |
| Start detection | `cd $HOME/SafeStepAI && ./start_safestep.sh` |
| Sign in | Use the username and password configured for the web service |

- The default script starts the audio player, optionally starts the device agent, then launches the AI container.
- Detection runs only from **12:45 to 13:15 Japan time** by default. Outside this window the process waits without using the camera.
- The initial detection settings in `safestep_run.py` are `LINE_Y=240`, `MARGIN=20`, `NORMAL_DIRECTION="DOWN"`, `REVERSE_WINDOW_SEC=30`, and `REVERSE_THRESHOLD=1`.

These are provisional values, not performance guarantees. The detection image is pinned to a tested digest; set `SAFESTEP_IMAGE` before startup only when intentionally using another image.

<a name="project-structure"></a>

## Project Structure

```text
.
├── docs/                         # Requirements, database design, diagrams
├── host/
│   ├── compose.yaml
│   ├── Dockerfile
│   └── host/                     # PHP application and APIs
├── pi/                           # Detection, audio, event-client scripts
├── LICENSE
├── THIRD_PARTY_LICENSES.md
├── README.md                     # English README
└── README.ja.md                  # Japanese README
```

<a name="configuration"></a>

## Configuration

| Location | Setting | Purpose |
| :--- | :--- | :--- |
| `host/.env` | `WEB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Web port and database connection/initialization. |
| `host/.env` | `APP_USERNAME`, `APP_PASSWORD_HASH`, `API_KEY` | Dashboard login and event API authentication. Use a password hash, not a plaintext password. |
| `host/private/config.php` | PHP configuration loaded from environment | Mounted read-only outside the web document root. See the host deployment guide. |
| `pi/start_safestep.sh` | `DASHBOARD_HOST`, `SAFESTEP_DEVICE` | Dashboard address and detection-device name; the script defaults the device name to `pi-01`. |
| Detection environment | `SAFESTEP_API_KEY`, optional `SAFESTEP_DEVICE_TOKEN` | Event API key and optional device-management token. The startup script can prompt for and save these locally. |
| Detection environment | `SAFESTEP_AUDIO_DEVICE`, `SAFESTEP_IMAGE` | Override the `aplay` output device or the pinned AI image. |
| `pi/safestep_run.py` | `LINE_Y`, `MARGIN`, `NORMAL_DIRECTION`, active-time constants | Calibrate line crossing and the detection window in the source. |
| `pi/safestep_client.py` | `SAFESTEP_UTC_OFFSET`, `SAFESTEP_QUEUE_MAX`, retry settings | Event timestamp offset and local queue behavior. Defaults include UTC+9, 5,000 queued events, and 5–60 second retry intervals. |

See [`host/README.md`](host/README.md) for exact server setup and [`pi/start_safestep.sh`](pi/start_safestep.sh) for detection startup behavior. Keep API keys, database passwords, login credentials, and `.env` files private.

<a name="evaluation-and-limitations"></a>

## Evaluation and Limitations

No verified accuracy, FPS, latency, or long-term reliability measurements are published in this repository. Before reporting results, record the test conditions and trial counts, including camera placement, resolution, lighting, crowding, occlusion, and walking speed.

- Detection retries after a camera/session failure every 5–60 seconds while the active window is open.
- The event queue retries delivery from 5 to 60 seconds and survives process restarts. It holds up to 5,000 events; when full, it drops the oldest entries.
- Events rejected as malformed by the API (HTTP 400/422) are dropped. Other failures are retried.
- Events have no unique ID, so a response lost after successful storage can result in a duplicate. Device failure or storage corruption can lose queued events.
- The audio player coalesces triggers during playback. A failed `aplay` process is reported in `alarm_player.log`.
- The default speaker device and virtual-line values are installation-specific and must be checked on the actual device.

<a name="privacy-and-operations"></a>

## Privacy and Operations

- The event API receives event metadata only; it does not receive camera frames. Check facility policies and privacy requirements before deployment.
- Track IDs are temporary tracking values, not names or personal identity records. The project is not intended for face recognition.
- The dashboard is served over HTTP. Keep it on a trusted LAN or VPN; do not expose it directly to the public internet.
- Dashboard login is locked for 15 minutes after five consecutive failures from the same client IP. See [`host/README.md`](host/README.md) for lockout behavior and recovery.
- Back up the database regularly and verify restoration. `docker compose down -v` deletes the database volume.
- The prototype does not replace safety equipment, signage, or staff supervision.

<a name="license-and-third-party-licenses"></a>

## License and Third-Party Licenses

SafeStep AI is licensed under the [MIT License](LICENSE). Third-party software, container, and model license information is maintained in [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md). That inventory distinguishes the Ultralytics library license from the model metadata's AGPL-3.0 declaration and records items that remain unverified. It is not a legal compliance determination.

<a name="credits-and-project-documents"></a>

## Credits and Project Documents

<table>
  <tr>
    <td width="50%" valign="top">
      <b>Project documents</b>
      <ul>
        <li><a href="docs/requirements-specification.md">Software requirements specification</a></li>
        <li><a href="docs/database-design.md">Database design</a></li>
        <li><a href="docs/project-plan.md">Project plan</a></li>
        <li><a href="docs/class_diagram.puml">Current implementation diagram (PlantUML)</a></li>
        <li><a href="docs/class_diagram.png">Architecture diagram (PNG)</a></li>
        <li><a href="host/README.md">Dashboard deployment and operation guide</a></li>
        <li><a href="THIRD_PARTY_LICENSES.md">Third-party license inventory</a></li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <b>Team</b>
      <ul>
        <li>TatsuyaTakigawa</li>
        <li><a href="https://github.com/Ryo7018">Ryo7018</a></li>
        <li><a href="https://github.com/kousukesaburi">kousukesaburi</a></li>
        <li><a href="https://github.com/mukai-bot">mukai-bot</a></li>
      </ul>
    </td>
  </tr>
</table>

The PlantUML file describes the current script/API layout. It is not the earlier conceptual class diagram.
