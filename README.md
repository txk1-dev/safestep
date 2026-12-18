<div align="center">

[![English](https://img.shields.io/badge/English-2563EB?style=flat-square)](README.md)
[![日本語](https://img.shields.io/badge/日本語-0F766E?style=flat-square)](README.ja.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/assets/safestep-banner-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="docs/assets/safestep-banner-light.svg">
  <img src="docs/assets/safestep-banner-light.svg" alt="SafeStep AI — wrong-way stair traffic detection" width="100%">
</picture>

</div>

[![License](https://img.shields.io/github/license/txk1-dev/safestep?style=for-the-badge&label=LICENSE&color=2563EB)](LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/txk1-dev/safestep/main?style=for-the-badge&label=UPDATED&color=0F766E)](https://github.com/txk1-dev/safestep/commits/main)
[![Open issues](https://img.shields.io/github/issues/txk1-dev/safestep?style=for-the-badge&label=ISSUES&color=EA580C)](https://github.com/txk1-dev/safestep/issues)

**An experimental Raspberry Pi and web-dashboard prototype for stairway crossing detection, local audible warnings, and event metadata.**

> [!WARNING]
> **Experimental project, not a certified safety system.** Detection accuracy and safety are not guaranteed. Do not use SafeStep AI as a replacement for safety equipment, signage, or staff supervision.

<div align="center">

[**Get started**](#quick-start) · [**How it works**](#how-it-works) · [**Architecture**](#system-architecture) · [**Technical reference**](#technical-reference)

</div>

## Why SafeStep

| DETECT | DECIDE | WARN | RECORD |
| :---: | :---: | :---: | :---: |
| Ultralytics YOLO tracks people | A virtual line infers `UP` or `DOWN` | A local player plays an alert | Metadata is queued and saved |

<a name="screenshots-and-demo"></a>

<details>
<summary><strong>Screenshots / Demo — opening this section will show project media when available</strong></summary>

No application screenshots or demo recordings are currently included in this repository.

<div align="center">

**Screenshot / demo placeholder**

<img src="docs/assets/safestep-banner-light.svg" alt="Media placeholder" width="720">

</div>

</details>

<a name="how-it-works"></a>

## How it works

```mermaid
flowchart LR
    A["Camera frame"] --> B["YOLO detect + track"]
    B --> C["Virtual-line position"]
    C --> D{"Direction crosses line?"}
    D -->|Yes| E["UP / DOWN crossing"]
    E --> F{"Opposite to normal?"}
    F -->|Yes| G["Trigger local audio"]
    E --> H["Queue event metadata"]
    H --> I["PHP API"]
    I --> J[("MariaDB")]
    F -->|No| H
```

1. The detection process captures camera frames and tracks people.
2. The center Y coordinate is compared with `LINE_Y` and `MARGIN`.
3. A side change creates an `UP` or `DOWN` crossing event.
4. A crossing opposite to `NORMAL_DIRECTION` triggers local audio.
5. The client queues the device name, time, track ID, direction, and reverse flag.
6. The API validates the event and writes it to MariaDB.
7. An authenticated user reviews events and reports in the dashboard.

<a name="system-architecture"></a>

## System architecture

```mermaid
flowchart LR
    subgraph EDGE["Detection device / Raspberry Pi"]
        CAM["Camera"] --> YOLO["Ultralytics YOLO"]
        YOLO --> LINE["Virtual-line crossing"]
        LINE -->|Wrong-way| PLAYER["Host audio player / aplay"]
        PLAYER --> SPEAKER["Speaker"]
        LINE --> QUEUE["Local event queue"]
        AGENT["Optional device agent"]
    end

    subgraph SERVER["Dashboard / Docker Compose"]
        WEB["PHP / Apache APIs"]
        WEB --> DB[("MariaDB")]
        BROWSER["Authenticated browser"] --> WEB
    end

    QUEUE -->|HTTP POST / JSON / API key| WEB
    AGENT -->|Heartbeat| WEB
    WEB -->|Settings response| AGENT
```

The detection device and dashboard can run separately. Event delivery contains metadata, not video. Detection does not depend on the optional device agent.

<a name="quick-start"></a>

## Quick start

<table>
  <tr>
    <td width="50%" valign="top">
      <b>1 — Dashboard</b>
      <pre><code>cd host
cp .env.example .env
docker compose up -d --build</code></pre>
    </td>
    <td width="50%" valign="top">
      <b>2 — Detection device</b>
      <pre><code>cd $HOME/SafeStepAI
./start_safestep.sh</code></pre>
    </td>
  </tr>
</table>

Set strong database credentials, `APP_USERNAME`, a password hash, and `API_KEY` before starting. Configure `DASHBOARD_HOST` and the camera line settings. Full setup is in [`host/README.md`](host/README.md).

<a name="technical-reference"></a>

## Technical reference

<details>
<summary><strong>Tech stack</strong></summary>

<p align="center">
  <img src="https://skillicons.dev/icons?i=python,php,docker,linux" alt="Python, PHP, Docker, and Linux">
</p>

| Area | Technology |
| :--- | :--- |
| Detection device | Raspberry Pi 5, Raspberry Pi OS 64-bit / ARM64 |
| Detection | Python, Ultralytics YOLO |
| Audio | `aplay` and a host-side Python player |
| Web application | PHP 8.3, Apache, PDO MySQL |
| Dashboard charts | Chart.js 4.4.8, loaded from jsDelivr |
| Database | MariaDB 11.4 |
| Deployment | Docker Engine and Docker Compose |

Model files use NCNN, so the AI runtime needs the `ncnn` package. `model_ncnn.py` imports NCNN and PyTorch but is not the default entry point. On pi-2, the locally built `safestep-ai-ncnn:1.0.20261020` image was verified to import NCNN and initialize the model; camera inference still needs real-window verification. PHP dependencies are not managed with Composer. See [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) for package versions and license evidence.

</details>

<details>
<summary><strong>Configuration</strong></summary>

| Location | Setting | Purpose |
| :--- | :--- | :--- |
| `host/.env` | `WEB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Web port and database connection/initialization |
| `host/.env` | `APP_USERNAME`, `APP_PASSWORD_HASH`, `API_KEY` | Dashboard login and event API authentication |
| `host/private/config.php` | PHP environment configuration | Read-only mount outside the web document root |
| `pi/start_safestep.sh` | `DASHBOARD_HOST`, `SAFESTEP_DEVICE` | Dashboard address and detection-device name |
| Detection environment | `SAFESTEP_API_KEY`, `SAFESTEP_DEVICE_TOKEN` | Event API key and optional management token |
| Detection environment | `SAFESTEP_AUDIO_DEVICE`, `SAFESTEP_IMAGE` | `aplay` device or pinned AI image override |
| `pi/safestep_run.py` | `LINE_Y`, `MARGIN`, `NORMAL_DIRECTION`, active-time constants | Line crossing and detection window |
| `pi/safestep_client.py` | `SAFESTEP_UTC_OFFSET`, `SAFESTEP_QUEUE_MAX`, retry settings | Timestamp and local queue behavior |

Defaults include UTC+9, a 5,000-event queue, and 5–60 second retry intervals. Keep credentials private.

</details>

<details>
<summary><strong>Usage and project structure</strong></summary>

- Start the dashboard with `docker compose up -d` in `host/`.
- Inspect services with `docker compose ps` and logs with `docker compose logs`.
- Run `./start_safestep.sh` from `$HOME/SafeStepAI` after setup.
- Sign in with the username and password configured for the web service.
- Detection runs from **12:45 to 13:15 Japan time** by default.

Initial detection values are `LINE_Y=240`, `MARGIN=20`, `NORMAL_DIRECTION="DOWN"`, `REVERSE_WINDOW_SEC=30`, and `REVERSE_THRESHOLD=1`. They are provisional and must be calibrated.

```text
docs/     Requirements, database design, diagrams
host/     PHP application, Docker Compose, MariaDB
pi/       Detection, audio, event-client scripts
LICENSE
THIRD_PARTY_LICENSES.md
README.md
README.ja.md
```

</details>

<details>
<summary><strong>Evaluation and limitations</strong></summary>

No verified accuracy, FPS, latency, or long-term reliability measurements are published. Before reporting results, record camera placement, resolution, lighting, crowding, occlusion, walking speed, and trial count.

- Camera/session failures retry every 5–60 seconds during the active window.
- Event delivery retries every 5–60 seconds and survives process restarts.
- The queue holds 5,000 events and drops the oldest entries when full.
- Malformed API events (HTTP 400/422) are dropped; other failures are retried.
- Events have no unique ID; lost responses can produce duplicates.
- Device failure or storage corruption can lose queued events.
- The audio player coalesces triggers during playback.
- The default speaker and virtual-line values must be checked on the actual device.

</details>

<details>
<summary><strong>Privacy and operations</strong></summary>

- The event API receives metadata only, never camera frames.
- Track IDs are temporary values, not names or identity records.
- The dashboard is HTTP; keep it on a trusted LAN or VPN.
- Five failed logins from the same IP lock it for 15 minutes.
- Back up the database and verify restoration regularly.
- `docker compose down -v` deletes the database volume.
- The prototype does not replace safety equipment, signage, or staff supervision.

</details>

## Features

- Detect and track people with Ultralytics YOLO.
- Infer `UP` or `DOWN` crossings from a virtual line.
- Trigger local audio for wrong-way crossings.
- Queue event metadata and retry delivery.
- Review event counts, reverse rates, recent events, and hourly summaries.
- Optionally register devices, check heartbeat, and change voice settings.
- Review usage reports by device, time, and date range.

## Project documents

- [Software requirements specification](docs/requirements-specification.md)
- [Database design](docs/database-design.md)
- [Project plan](docs/project-plan.md)
- [Current implementation diagram](docs/class_diagram.puml)
- [Architecture diagram](docs/class_diagram.png)
- [Dashboard deployment and operation guide](host/README.md)
- [Third-party license inventory](THIRD_PARTY_LICENSES.md)

## License

SafeStep AI is licensed under the [MIT License](LICENSE). Third-party license evidence is maintained in [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md). This inventory distinguishes the Ultralytics library license from model metadata and is not a legal compliance determination.

## Team

- TatsuyaTakigawa
- [Ryo7018](https://github.com/Ryo7018)
- [kousukesaburi](https://github.com/kousukesaburi)
- [mukai-bot](https://github.com/mukai-bot)
