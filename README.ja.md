<div align="center">

[![English](https://img.shields.io/badge/English-2563EB?style=flat-square)](README.md)
[![日本語](https://img.shields.io/badge/日本語-0F766E?style=flat-square)](README.ja.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/assets/safestep-banner-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="docs/assets/safestep-banner-light.svg">
  <img src="docs/assets/safestep-banner-light.svg" alt="SafeStep AI — 階段の逆走検知システム" width="100%">
</picture>

</div>

[![ライセンス](https://img.shields.io/github/license/txk1-dev/safestep?style=for-the-badge&label=LICENSE&color=2563EB)](LICENSE)
[![最終更新](https://img.shields.io/github/last-commit/txk1-dev/safestep/main?style=for-the-badge&label=UPDATED&color=0F766E)](https://github.com/txk1-dev/safestep/commits/main)
[![未解決のIssue](https://img.shields.io/github/issues/txk1-dev/safestep?style=for-the-badge&label=ISSUES&color=EA580C)](https://github.com/txk1-dev/safestep/issues)

**階段の通過方向を検知し、逆走時に端末上で警告し、イベント情報を記録するRaspberry Pi・Webダッシュボード試作です。**

> [!WARNING]
> **安全認証を受けたシステムではなく、開発中の試作です。** 検知精度や安全性を保証しません。安全設備・掲示・人員による管理の代わりとして使用しないでください。

<div align="center">

[**導入手順**](#クイックスタート) · [**動作の流れ**](#動作の流れ) · [**システム構成**](#システム構成) · [**技術リファレンス**](#技術リファレンス)

</div>

## SafeStepが目指すこと

| 検知 | 判定 | 警告 | 記録 |
| :---: | :---: | :---: | :---: |
| Ultralytics YOLOで人物を追跡 | 仮想ラインで `UP` / `DOWN` を推定 | 逆走時に端末上で警告音 | メタデータをキューして保存 |

<a name="スクリーンショットデモ"></a>

<details>
<summary><strong>スクリーンショット／デモ — プロジェクト画像を用意できたらこの枠を更新</strong></summary>

アプリケーションのスクリーンショットやデモ録画は、現在リポジトリに含まれていません。

<div align="center">

**スクリーンショット／デモのプレースホルダー**

<img src="docs/assets/safestep-banner-light.svg" alt="メディアプレースホルダー" width="720">

</div>

</details>

<a name="動作の流れ"></a>

## 動作の流れ

```mermaid
flowchart LR
    A["カメラ映像"] --> B["YOLO検出・追跡"]
    B --> C["仮想ライン上の位置"]
    C --> D{"ラインを通過?"}
    D -->|はい| E["UP / DOWN通過"]
    E --> F{"通常方向と逆?"}
    F -->|はい| G["端末上の音声を再生"]
    E --> H["イベント情報をキューへ"]
    H --> I["PHP API"]
    I --> J[("MariaDB")]
    F -->|いいえ| H
```

1. 検知プロセスがカメラ映像を取得し、人物を追跡します。
2. バウンディングボックス中心のY座標と `LINE_Y`、`MARGIN` を比較します。
3. ラインの反対側へ移動すると、`UP` または `DOWN` の通過イベントになります。
4. `NORMAL_DIRECTION` と逆方向の通過では端末上で音声を再生します。
5. クライアントは端末名、時刻、追跡ID、方向、逆走フラグをキューに保存します。
6. APIがイベントを検証し、MariaDBへ登録します。
7. 認証済みユーザーがダッシュボードでイベントやレポートを確認します。

<a name="システム構成"></a>

## システム構成

```mermaid
flowchart LR
    subgraph EDGE["検知端末 / Raspberry Pi"]
        CAM["カメラ"] --> YOLO["Ultralytics YOLO"]
        YOLO --> LINE["仮想ライン通過判定"]
        LINE -->|逆走| PLAYER["ホスト側音声プレイヤー / aplay"]
        PLAYER --> SPEAKER["スピーカー"]
        LINE --> QUEUE["ローカルイベントキュー"]
        AGENT["任意の端末エージェント"]
    end

    subgraph SERVER["ダッシュボード / Docker Compose"]
        WEB["PHP / Apache API"]
        WEB --> DB[("MariaDB")]
        BROWSER["認証済みブラウザー"] --> WEB
    end

    QUEUE -->|HTTP POST / JSON / APIキー| WEB
    AGENT -->|heartbeat| WEB
    WEB -->|設定応答| AGENT
```

検知端末とダッシュボードは別々に動作できます。イベント送信に映像は含みません。検知は任意の端末エージェントに依存しません。

<a name="クイックスタート"></a>

## クイックスタート

<table>
  <tr>
    <td width="50%" valign="top">
      <b>1 — ダッシュボード</b>
      <pre><code>cd host
cp .env.example .env
docker compose up -d --build</code></pre>
    </td>
    <td width="50%" valign="top">
      <b>2 — 検知端末</b>
      <pre><code>cd $HOME/SafeStepAI
./start_safestep.sh</code></pre>
    </td>
  </tr>
</table>

起動前に強力なDB認証情報、`APP_USERNAME`、パスワードハッシュ、`API_KEY`を設定してください。`DASHBOARD_HOST`とカメラライン設定も調整します。詳細は [`host/README.md`](host/README.md) を参照してください。

<a name="技術リファレンス"></a>

## 技術リファレンス

<details>
<summary><strong>技術スタック</strong></summary>

<p align="center">
  <img src="https://skillicons.dev/icons?i=python,php,docker,linux" alt="Python、PHP、Docker、Linux">
</p>

| 領域 | 技術 |
| :--- | :--- |
| 検知端末 | Raspberry Pi 5、Raspberry Pi OS 64-bit / ARM64 |
| 検知 | Python、Ultralytics YOLO |
| 音声 | `aplay`、ホスト側Pythonプレイヤー |
| Webアプリケーション | PHP 8.3、Apache、PDO MySQL |
| ダッシュボードのグラフ | Chart.js 4.4.8（jsDelivrから読み込み） |
| データベース | MariaDB 11.4 |
| 配備 | Docker Engine、Docker Compose |

モデルファイルはNCNN形式のため、`ncnn` パッケージが必要です。`model_ncnn.py` もNCNNとPyTorchをimportしますが、標準のエントリーポイントではありません。pi-2ではローカルにビルドした `safestep-ai-ncnn:1.0.20261020` イメージでNCNNのimportとモデル初期化を確認済みです。カメラ推論は実稼働時間帯の確認が必要です。PHP依存にComposerは使用しません。パッケージ版とライセンス根拠は [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) を参照してください。

</details>

<details>
<summary><strong>設定</strong></summary>

| 場所 | 設定 | 用途 |
| :--- | :--- | :--- |
| `host/.env` | `WEB_PORT`、`DB_NAME`、`DB_USER`、`DB_PASSWORD`、`DB_ROOT_PASSWORD` | WebポートとDB接続・初期化 |
| `host/.env` | `APP_USERNAME`、`APP_PASSWORD_HASH`、`API_KEY` | ダッシュボードログインとイベントAPI認証 |
| `host/private/config.php` | 環境変数を読み込むPHP設定 | 公開ディレクトリ外の読み取り専用マウント |
| `pi/start_safestep.sh` | `DASHBOARD_HOST`、`SAFESTEP_DEVICE` | ダッシュボードのアドレスと検知端末名 |
| 検知環境 | `SAFESTEP_API_KEY`、`SAFESTEP_DEVICE_TOKEN` | イベントAPIキーと任意の管理トークン |
| 検知環境 | `SAFESTEP_AUDIO_DEVICE`、`SAFESTEP_IMAGE` | `aplay`出力や固定AIイメージの上書き |
| `pi/safestep_run.py` | `LINE_Y`、`MARGIN`、`NORMAL_DIRECTION`、稼働時間定数 | ライン通過と検知時間帯 |
| `pi/safestep_client.py` | `SAFESTEP_UTC_OFFSET`、`SAFESTEP_QUEUE_MAX`、再試行設定 | 時刻とローカルキューの動作 |

既定値はUTC+9、最大5,000件、再試行間隔5〜60秒です。認証情報は安全に管理してください。

</details>

<details>
<summary><strong>使い方・プロジェクト構成</strong></summary>

- ダッシュボードは`host/`で `docker compose up -d` を実行します。
- `docker compose ps`、`docker compose logs`で状態とログを確認します。
- セットアップ後、`$HOME/SafeStepAI`で`./start_safestep.sh`を実行します。
- Webアプリに設定したユーザー名とパスワードでログインします。
- 検知は既定で**日本時間12:45〜13:15**のみ動作します。

検知初期値は `LINE_Y=240`、`MARGIN=20`、`NORMAL_DIRECTION="DOWN"`、`REVERSE_WINDOW_SEC=30`、`REVERSE_THRESHOLD=1`です。仮の値であり、実機で調整が必要です。

```text
docs/     要求仕様、DB設計、図
host/     PHPアプリ、Docker Compose、MariaDB
pi/       検知、音声、イベント送信スクリプト
LICENSE
THIRD_PARTY_LICENSES.md
README.md
README.ja.md
```

</details>

<details>
<summary><strong>評価と制約</strong></summary>

精度、FPS、遅延、長期稼働の信頼性について検証済みの測定値はありません。結果を報告する際は、カメラ位置、解像度、照明、混雑、遮蔽、歩行速度、試行数を記録してください。

- カメラや検知セッション障害時は稼働時間帯に5〜60秒間隔で再試行します。
- イベントは5〜60秒間隔で再送し、プロセス再起動後も保持されます。
- キューは最大5,000件で、上限時は古いイベントから削除します。
- HTTP 400/422で拒否された形式不正のイベントは削除し、それ以外は再試行します。
- イベントに一意IDがないため、保存後の応答喪失で二重登録される場合があります。
- 端末故障やストレージ破損でキューが失われる場合があります。
- 音声プレイヤーは再生中のトリガーをまとめます。
- スピーカー出力先と仮想ラインの値は実機で確認が必要です。

</details>

<details>
<summary><strong>プライバシーと運用</strong></summary>

- イベントAPIはメタデータのみを受け、カメラ映像は受けません。
- 追跡IDは氏名や個人情報ではない一時的な値です。
- ダッシュボードはHTTPで、信頼できるLANまたはVPN内で利用してください。
- 同一IPから5回連続でログイン失敗すると15分間ロックします。
- DBを定期的にバックアップし、復元を確認してください。
- `docker compose down -v`はDBボリュームを削除します。
- 本試作は安全設備、掲示、人員による管理の代わりになりません。

</details>

## 機能

- Ultralytics YOLOで人物を検出・追跡します。
- 仮想ラインから `UP` または `DOWN` の通過を推定します。
- 逆走時に端末上で音声を再生します。
- イベント情報をキューイングし、送信を再試行します。
- 件数、逆走率、最新イベント、時間別集計を確認できます。
- 任意で端末登録、heartbeat監視、音声設定変更ができます。
- 端末別、時間帯別、期間別の利用レポートを確認できます。

## プロジェクト資料

- [ソフトウェア要求仕様書](docs/requirements-specification.md)
- [データベース設計書](docs/database-design.md)
- [プロジェクト計画書](docs/project-plan.md)
- [現行実装の構成図](docs/class_diagram.puml)
- [システム構成図（PNG）](docs/class_diagram.png)
- [ダッシュボード構築・運用ガイド](host/README.md)
- [第三者ライセンス一覧](THIRD_PARTY_LICENSES.md)

## ライセンス

SafeStep AIは[MIT License](LICENSE)で公開されています。第三者ライセンス情報は [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) にまとめています。Ultralyticsライブラリ本体とモデルメタデータのライセンス表記を区別していますが、法的適合性の判断ではありません。

## チーム

- TatsuyaTakigawa
- [Ryo7018](https://github.com/Ryo7018)
- [kousukesaburi](https://github.com/kousukesaburi)
- [mukai-bot](https://github.com/mukai-bot)
