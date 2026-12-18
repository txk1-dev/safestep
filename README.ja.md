<div align="center">

# SafeStep AI

### 階段の逆走検知・音声注意喚起システム

**Raspberry Pi + Ultralytics YOLO + PHP ダッシュボード**

階段の通過方向を検知し、逆走時に端末上で警告し、イベント情報を記録する試作プロジェクトです。

[![ライセンス](https://img.shields.io/github/license/txk1-dev/safestep?style=for-the-badge&label=LICENSE&color=2563EB)](LICENSE)
[![最終更新](https://img.shields.io/github/last-commit/txk1-dev/safestep/main?style=for-the-badge&label=UPDATED&color=0F766E)](https://github.com/txk1-dev/safestep/commits/main)
[![未解決のIssue](https://img.shields.io/github/issues/txk1-dev/safestep?style=for-the-badge&label=ISSUES&color=EA580C)](https://github.com/txk1-dev/safestep/issues)

[**導入手順**](#インストール) · [**システム構成**](#システム構成) · [**設定**](#設定) · [English](README.md)

</div>

<table>
  <tr>
    <td align="center"><b>検知</b><br/>YOLO追跡</td>
    <td align="center"><b>判定</b><br/>仮想ライン方向</td>
    <td align="center"><b>警告</b><br/>端末上の音声</td>
    <td align="center"><b>記録</b><br/>キュー + MariaDB</td>
  </tr>
</table>

> [!WARNING]
> **安全認証を受けたシステムではなく、開発中の試作です。** 検知精度や安全性を保証しません。安全設備・掲示・人員による管理の代わりとして使用しないでください。

---

<a name="contents"></a>

## ナビゲーション

| はじめに | システム理解 | 配備・運用 |
| :--- | :--- | :--- |
| [概要](#概要) · [機能](#機能) | [システム構成](#システム構成) · [技術スタック](#技術スタック) | [インストール](#インストール) · [使い方](#使い方) |
| [スクリーンショット・デモ](#スクリーンショットデモ) · [プロジェクト構成](#プロジェクト構成) | [設定](#設定) · [評価と制約](#評価と制約) | [プライバシーと運用](#プライバシーと運用) · [ライセンス](#ライセンス) · [クレジット・資料](#クレジット関連資料) |

<a name="概要"></a>

## 概要

SafeStep AIは、一方向通行が指定された階段で逆方向の通行に気づきやすくする方法を試作するプロジェクトです。Raspberry Piで人物を検出・追跡し、仮想ラインの通過方向を判定します。設定方向と逆向きの通過時には端末上で音声を再生し、イベント情報を別端末のWebダッシュボードへ送信します。

| 項目 | 動作 |
| :--- | :--- |
| **検知** | Ultralytics YOLOで人物を検出・追跡し、仮想ラインから通過方向を推定します。 |
| **警告** | 逆走と判定した場合、端末上の音声プレイヤーが警告音を再生します。 |
| **イベント記録** | クライアントがイベント情報をPHP APIへ送り、MariaDBに保存します。映像フレームはイベントAPIへ送信しません。 |
| **評価** | 検証済みの精度や性能の測定値はこのリポジトリに掲載していません。実際の設置条件での試験が必要です。 |

<a name="スクリーンショットデモ"></a>

## スクリーンショット・デモ

アプリケーションのスクリーンショットやデモ録画は、現在リポジトリに含まれていません。システム構成図は以下に掲載しています。ソース図は [`docs/class_diagram.png`](docs/class_diagram.png) でも確認できます。

<a name="機能"></a>

## 機能

<table>
  <tr>
    <td width="33%" valign="top">
      <b>🎯 方向検知</b><br/>
      Ultralytics YOLOで人物を追跡し、仮想ラインから <code>UP</code> または <code>DOWN</code> を推定します。
    </td>
    <td width="33%" valign="top">
      <b>🔊 端末内警告</b><br/>
      通過方向と通常方向を比較し、逆走時に端末上で音声を再生します。
    </td>
    <td width="33%" valign="top">
      <b>📦 安定した送信</b><br/>
      イベント情報を検知端末にキューイングし、ダッシュボード復旧後に再送します。
    </td>
  </tr>
  <tr>
    <td valign="top">
      <b>📊 イベントダッシュボード</b><br/>
      件数、逆走率、最新イベント、時間別集計を認証付き画面で確認できます。
    </td>
    <td valign="top">
      <b>🛠️ 任意の端末管理</b><br/>
      端末トークンを設定すると、登録とheartbeatによる状態監視が可能です。
    </td>
    <td valign="top">
      <b>📅 利用レポート</b><br/>
      端末、時間帯、期間で利用状況を確認できます。
    </td>
  </tr>
</table>

### 検知からイベント記録まで

```mermaid
flowchart LR
    A["カメラ映像"] --> B["YOLO検出・追跡"]
    B --> C["仮想ライン上の位置"]
    C --> D{"ライン反対側へ移動?"}
    D -->|はい| E["UP / DOWN通過"]
    E --> F{"通常方向と逆?"}
    F -->|はい| G["端末上の音声を再生"]
    E --> H["イベント情報をキューへ"]
    H --> I["PHP API"]
    I --> J[("MariaDB")]
    F -->|いいえ| H
```

1. 検知プロセスがカメラ映像を取得し、人物を追跡します。
2. バウンディングボックス中心のY座標と `LINE_Y`、`MARGIN` を比較し、仮想ラインのどちら側にいるかを判定します。
3. 追跡対象がラインの反対側へ移動すると、`UP` または `DOWN` の通過イベントを生成します。
4. `NORMAL_DIRECTION` と逆方向の通過では、端末上で音声再生を開始します。
5. クライアントは端末名、検知時刻、追跡ID、方向、逆走フラグをキューに保存します。
6. APIがイベントを検証し、MariaDBに登録します。
7. 認証済みユーザーがダッシュボードでイベントやレポートを確認します。

<a name="システム構成"></a>

## システム構成

```mermaid
flowchart LR
    subgraph EDGE["検知端末 / Raspberry Pi"]
        CAM["カメラ"] --> YOLO["Ultralytics YOLO<br/>検出・追跡"]
        YOLO --> LINE["仮想ライン通過判定"]
        LINE -->|逆走| TRIGGER["端末上のトリガーファイル"]
        TRIGGER --> PLAYER["ホスト側音声プレイヤー / aplay"]
        PLAYER --> SPEAKER["スピーカー"]
        LINE --> CLIENT["イベントクライアント"]
        CLIENT --> QUEUE["ローカルイベントキュー"]
        AGENT["任意の端末エージェント"]
    end

    subgraph SERVER["ダッシュボード / Docker Compose"]
        WEB["PHP / Apache<br/>イベント・端末・ダッシュボードAPI"]
        WEB --> DB[("MariaDB")]
        BROWSER["認証済みブラウザー"] --> WEB
    end

    QUEUE -->|HTTP POST / JSON / APIキー| WEB
    AGENT -->|heartbeat| WEB
    WEB -->|設定応答| AGENT
```

検知端末とダッシュボードは別々の端末で動作できます。イベントクライアントが送信するのはメタデータであり、映像ではありません。端末トークンを設定すると、任意の端末エージェントがheartbeatを送り、設定値を取得します。エージェントがなくても検知は継続します。Webとデータベースは別々のDocker Composeサービスとして動作します。

<a name="技術スタック"></a>

## 技術スタック

<p align="center">
  <img src="https://skillicons.dev/icons?i=python,php,docker,linux" alt="Python、PHP、Docker、Linux" />
</p>

| 領域 | 技術 |
| :--- | :--- |
| **検知端末** | Raspberry Pi 5、Raspberry Pi OS 64-bit / ARM64 |
| **検知** | Python、Ultralytics YOLO。OpenCVはカメラ試験用ユーティリティで使用 |
| **音声** | `aplay`、ホスト側Pythonプレイヤー |
| **Webアプリケーション** | PHP 8.3、Apache、PDO MySQL |
| **ダッシュボードのグラフ** | Chart.js 4.4.8（jsDelivrから読み込み） |
| **データベース** | MariaDB 11.4 |
| **配備** | Docker Engine、Docker Compose |

モデルファイルはNCNN形式のため、Ultralytics経由で読み込むAI実行環境に `ncnn` パッケージが必要です。別の `model_ncnn.py` ヘルパーもNCNNとPyTorchをimportしますが、標準のエントリーポイントではありません。pi-2では `safestep-ai-ncnn:1.0.20261020` 派生イメージでNCNNのimportとモデル初期化を確認しました。カメラを使った推論は稼働時間帯に未確認です。PHP依存にComposerは使用していません。パッケージ版とライセンス根拠は [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) を参照してください。

<a name="インストール"></a>

## インストール

### 1 · ダッシュボード端末

Raspberry Pi OS 64-bit / ARM64、Docker Engine、Docker Compose pluginを用意します。設定、データベース移行、バックアップ、復元の詳細は [`host/README.md`](host/README.md) を参照してください。

```bash
cd host
cp .env.example .env
# .env内の認証情報とAPIキーのプレースホルダーを置き換える
# host/README.mdの説明に従いprivate/config.phpを作成する
docker compose up -d --build
```

`DB_PASSWORD` と `DB_ROOT_PASSWORD` には別々の強力な値を設定し、`APP_USERNAME`、パスワードハッシュ、`API_KEY`も設定してください。`.env`や認証情報をコミットしないでください。起動後、`http://<ダッシュボード端末のIPアドレス>:8080/`を開きます。

### 2 · 検知端末

`pi/` の必要な検知ファイル（`start_safestep.sh`、`safestep_run.py`、YOLOモデルを含む）を、`safestep_run.py` が直下に置かれるように `$HOME/SafeStepAI` へ配置します。起動スクリプト内の `DASHBOARD_HOST` をダッシュボードのアドレスに設定してください。カメラとスピーカーが使用できることを確認し、APIキーを設定したうえで、カメラ画角に合わせてライン設定を調整します。

初回の対話的な起動時にAPIキーの入力を求められ、`$HOME/.config/safestep/` に保存できます。端末トークンは任意です。設定しなくても検知とイベント送信は動作しますが、遠隔での端末監視と設定変更は無効になります。

<a name="使い方"></a>

## 使い方

| 手順 | コマンドまたは操作 |
| :--- | :--- |
| ダッシュボード起動 | `cd host && docker compose up -d` |
| サービス確認 | `docker compose ps` と `docker compose logs` |
| 検知開始 | `cd $HOME/SafeStepAI && ./start_safestep.sh` |
| ログイン | Webアプリに設定したユーザー名とパスワードを使用 |

- 初期スクリプトは音声プレイヤーを起動し、必要に応じて端末エージェントを起動した後、AIコンテナを実行します。
- 検知は既定で **日本時間12:45〜13:15** のみ動作します。それ以外の時間はカメラを使わず待機します。
- `safestep_run.py` の検知初期値は `LINE_Y=240`、`MARGIN=20`、`NORMAL_DIRECTION="DOWN"`、`REVERSE_WINDOW_SEC=30`、`REVERSE_THRESHOLD=1`です。

これらは設置環境に合わせるための仮の値であり、性能保証ではありません。検知イメージは動作確認済みのダイジェストで固定されています。別のイメージを使う場合は、意図を確認したうえで起動前に `SAFESTEP_IMAGE` を設定してください。

<a name="プロジェクト構成"></a>

## プロジェクト構成

```text
.
├── docs/                         # 要求仕様、DB設計、図
├── host/
│   ├── compose.yaml
│   ├── Dockerfile
│   └── host/                     # PHPアプリケーションとAPI
├── pi/                           # 検知、音声、イベント送信スクリプト
├── LICENSE
├── THIRD_PARTY_LICENSES.md
├── README.md                     # 英語版
└── README.ja.md                  # 日本語版
```

<a name="設定"></a>

## 設定

| 場所 | 設定 | 用途 |
| :--- | :--- | :--- |
| `host/.env` | `WEB_PORT`、`DB_NAME`、`DB_USER`、`DB_PASSWORD`、`DB_ROOT_PASSWORD` | Webポートとデータベース接続・初期化 |
| `host/.env` | `APP_USERNAME`、`APP_PASSWORD_HASH`、`API_KEY` | ダッシュボードログインとイベントAPI認証。平文パスワードではなくハッシュを設定 |
| `host/private/config.php` | 環境変数を読み込むPHP設定 | Web公開ディレクトリ外から読み取り専用でマウント。詳細はホスト運用ガイドを参照 |
| `pi/start_safestep.sh` | `DASHBOARD_HOST`、`SAFESTEP_DEVICE` | ダッシュボードのアドレスと検知端末名。端末名の既定値は `pi-01` |
| 検知端末の環境 | `SAFESTEP_API_KEY`、任意の `SAFESTEP_DEVICE_TOKEN` | イベントAPIキーと任意の端末管理トークン。起動スクリプトから入力・ローカル保存が可能 |
| 検知端末の環境 | `SAFESTEP_AUDIO_DEVICE`、`SAFESTEP_IMAGE` | `aplay` 出力デバイス、または固定AIイメージの上書き |
| `pi/safestep_run.py` | `LINE_Y`、`MARGIN`、`NORMAL_DIRECTION`、稼働時間定数 | ソース内でライン通過条件と検知時間帯を調整 |
| `pi/safestep_client.py` | `SAFESTEP_UTC_OFFSET`、`SAFESTEP_QUEUE_MAX`、再試行設定 | イベント時刻のUTCオフセットとローカルキューの動作。既定はUTC+9、最大5,000件、再試行間隔5〜60秒 |

サーバー設定の詳細は [`host/README.md`](host/README.md)、検知起動時の動作は [`pi/start_safestep.sh`](pi/start_safestep.sh) を参照してください。APIキー、DBパスワード、ログイン情報、`.env` ファイルは安全に管理してください。

<a name="評価と制約"></a>

## 評価と制約

精度、FPS、遅延、長期稼働の信頼性について、検証済みの測定値はこのリポジトリにありません。結果を報告する際は、カメラの設置位置・解像度、照明、混雑、遮蔽、歩行速度などの試験条件と試行数を記録してください。

- カメラや検知セッションに障害が起きた場合、稼働時間帯の間は5〜60秒間隔で再試行します。
- イベントキューは5〜60秒間隔で送信を再試行し、プロセス再起動後も保持されます。最大5,000件で、上限を超えると古いイベントから削除します。
- APIが形式不正として拒否したイベント（HTTP 400/422）は削除し、それ以外の失敗は再試行します。
- イベントに一意のIDはないため、保存成功後に応答が失われると二重登録される可能性があります。端末の故障やストレージ破損ではキュー内のイベントが失われる場合があります。
- 音声プレイヤーは再生中のトリガーをまとめます。`aplay` が異常終了した場合は `alarm_player.log` に記録します。
- スピーカー出力先と仮想ラインの値は設置環境に依存するため、実機で確認が必要です。

<a name="プライバシーと運用"></a>

## プライバシーと運用

- イベントAPIが受信するのはイベント情報であり、カメラ映像ではありません。設置前に施設の規則とプライバシー要件を確認してください。
- 追跡IDは一時的な処理用の値で、氏名などの個人識別情報ではありません。本プロジェクトは顔認識を目的としていません。
- ダッシュボードはHTTPで提供されます。信頼できるLANまたはVPN内で利用し、インターネットへ直接公開しないでください。
- 同一接続元IPから5回連続でログインに失敗すると、15分間ロックされます。詳細は [`host/README.md`](host/README.md) を参照してください。
- DBを定期的にバックアップし、復元できることを確認してください。`docker compose down -v` はDBボリュームを削除します。
- 本試作は安全設備、掲示、人員による管理の代わりにはなりません。

<a name="ライセンス"></a>

## ライセンス

SafeStep AIは [MIT License](LICENSE) で公開されています。第三者ソフトウェア、コンテナ、モデルのライセンス情報は [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) にまとめています。Ultralyticsライブラリ本体とモデルメタデータに記載されたAGPL-3.0を区別し、未確認事項も記録しています。この一覧は法的適合性の判断ではありません。

<a name="クレジット関連資料"></a>

## クレジット・関連資料

<table>
  <tr>
    <td width="50%" valign="top">
      <b>プロジェクト資料</b>
      <ul>
        <li><a href="docs/requirements-specification.md">ソフトウェア要求仕様書</a></li>
        <li><a href="docs/database-design.md">データベース設計書</a></li>
        <li><a href="docs/project-plan.md">プロジェクト計画書</a></li>
        <li><a href="docs/class_diagram.puml">現行実装の構成図（PlantUML）</a></li>
        <li><a href="docs/class_diagram.png">システム構成図（PNG）</a></li>
        <li><a href="host/README.md">ダッシュボード構築・運用ガイド</a></li>
        <li><a href="THIRD_PARTY_LICENSES.md">第三者ライセンス一覧</a></li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <b>チーム</b>
      <ul>
        <li>TatsuyaTakigawa</li>
        <li><a href="https://github.com/Ryo7018">Ryo7018</a></li>
        <li><a href="https://github.com/kousukesaburi">kousukesaburi</a></li>
        <li><a href="https://github.com/mukai-bot">mukai-bot</a></li>
      </ul>
    </td>
  </tr>
</table>

PlantUMLファイルは現行のスクリプト/API構成を示すもので、以前の概念的なクラス図とは異なります。
