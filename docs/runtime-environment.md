# SafeStep AI 実行環境・依存パッケージ調査

- 確認日：2026年12月19日
- 対象：リポジトリ、Raspberry Piホスト環境、稼働中AIコンテナ、およびDocker設定
- 本書は調査結果の要約です。取得時の端末コマンドや生ログは掲載していません。

## 要点

- `host`、`pi-1`、`pi-2`のホストOSはいずれもDebian GNU/Linux 13.8（trixie）/ `aarch64`、Python 3.13.5、pip 25.1.1でした。
- AI推論はホストのPython環境ではなく、ダイジェスト固定のUltralyticsイメージを使うコンテナで動作します。pi-2ではNCNNを加えたローカル派生イメージも作成しました。
- pi-2では2026年12月19日にNCNN入りの派生AIイメージをビルドし、`ncnn 1.0.20261020`のimportとモデル初期化を確認しました。カメラを使った検知は稼働時間外だったため未確認です。
- WebとDBはそれぞれPHP 8.3系およびMariaDB 11.4のイメージタグまで確認できました。実際のパッチ版やイメージdigestは未確認です。
- [`pi/requirements.txt`](../pi/requirements.txt)にはAIコンテナで観測した版を記録しています。`opencv-python-headless`は実環境と一致しますが、`ncnn`はpi-1だけで確認されました。このファイルは完全なロックファイルではありません。

## 実行環境

| 環境 | OS / アーキテクチャ | Python / pip | イメージ・確認状況 |
| --- | --- | --- | --- |
| `host`（ダッシュボードPiのホスト） | Debian GNU/Linux 13.8 (trixie), `aarch64` | Python 3.13.5 / pip 25.1.1 | WebとMariaDBコンテナが稼働 |
| `pi-1` ホスト | Debian GNU/Linux 13.8 (trixie), `aarch64` | Python 3.13.5 / pip 25.1.1 | AIコンテナが稼働 |
| `pi-2` ホスト | Debian GNU/Linux 13.8 (trixie), `aarch64` | Python 3.13.5 / pip 25.1.1 | AIコンテナが稼働 |
| AIコンテナ（pi-1） | コンテナOS・アーキテクチャ未確認 | Python 3.13系、pip版未確認 | `ultralytics/ultralytics@sha256:167ae810552a4b337164863df0b0181ae611b3b256328e0b26de23bf024e9cdb` |
| AIコンテナ（pi-2） | コンテナOS・アーキテクチャ未確認 | Python 3.13系、pip版未確認 | 上記digestをベースにしたローカル派生イメージ`safestep-ai-ncnn:1.0.20261020` |
| Webコンテナ | Debian Bookwormベース | PHP 8.3系。パッチ版とApache実版は未確認 | `php:8.3-apache-bookworm`を基にローカルビルド。digest未確認。`pdo_mysql`を有効化 |
| DBコンテナ | コンテナOS未確認 | MariaDBのパッチ版未確認 | `mariadb:11.4`。digest未確認 |

## AIコンテナのPythonパッケージ

| Distribution | pi-1 | pi-2 | 用途・依存関係 |
| --- | --- | --- | --- |
| `ultralytics` | 8.4.203 | 8.4.203 | `safestep_run.py`の人物検出・追跡で使用する直接依存 |
| `opencv-python-headless` | 5.0.0.93 | 5.0.0.93 | `cv2`を提供。Ultralyticsの依存として記録され、`camera_test.py`でも使用 |
| `numpy` | 2.3.5 | 2.3.5 | `model_ncnn.py`からimport。ほかのAIパッケージも依存 |
| `torch` | 2.15.0+cpu | 2.15.0+cpu | `model_ncnn.py`からimport。Ultralyticsも依存 |
| `torchvision` | 0.29.2+cpu | 0.29.2+cpu | Ultralyticsの依存。SafeStepのPythonソースから直接importしていない |
| `ultralytics-thop` | 2.2.5 | 2.2.5 | Ultralyticsの依存 |
| `ncnn` | 1.0.20261020 | 1.0.20261020（派生イメージ） | NCNN形式モデルの実行に必要。pi-2では派生イメージを作成してimportを確認 |
| `opencv-python` | 未導入 | 未導入 | requirementsに記載されているが、コンテナ内で確認されたのはheadless版 |

### 依存関係の区分

- 起動経路の中心は`ultralytics`（`safestep_run.py`）です。
- `cv2`（`camera_test.py`）と`numpy` / `ncnn` / `torch`（`yolo26n_ncnn_model/model_ncnn.py`）は補助コードからも使用されています。`model_ncnn.py`自体は標準の起動スクリプトから呼び出されませんが、標準起動経路もUltralytics経由でNCNN形式モデルを読み込みます。
- `torchvision`と`ultralytics-thop`は推移的依存です。その他のPythonコードは`json`、`os`、`threading`、`time`、`urllib`、`datetime`、`subprocess`などの標準ライブラリを使用します。
- ホストのPython環境では、確認対象のUltralytics、OpenCV、PyTorch、NCNNは未導入でした。`numpy 2.2.4`は`host`、`pi-1`、`pi-2`のホストで確認されましたが、ホスト側SafeStepコードの依存ではありません。
- ホストには`picamera2 0.3.39`、`pygame 2.6.1`、`av 14.2.0`もインストールされていましたが、現在のSafeStepソースからのimportは確認されていません。

パッケージメタデータの`Requires`には、`matplotlib`、`nvidia-ml-py`、`pillow`、`polars`、`psutil`、`requests`、`filelock`、`fsspec`、`jinja2`、`networkx`、`setuptools`、`sympy`、`typing-extensions`、`portalocker`、`tqdm`なども記録されています。これは依存要求名の一覧であり、全パッケージが両コンテナに導入済みであることや、各バージョンを示すものではありません。

### pi-2のNCNN追加確認

2026年12月19日に、pi-2でベースのdigest固定イメージから`safestep-ai-ncnn:1.0.20261020`をビルドしました。`ncnn`のimportとバージョン確認に成功し、起動スクリプトでもUltralyticsモデルの初期化後にスケジューラーが開始しました。その実行は既定の稼働時間（日本時間12:45〜13:15）外だったため、待機中に終了されており、カメラを使った推論はまだ確認していません。

この派生イメージはpi-2のDockerローカルイメージです。起動時には`SAFESTEP_IMAGE=safestep-ai-ncnn:1.0.20261020`を指定する必要があります。スクリプトの既定イメージやリポジトリのDocker設定は変更していません。

## 依存管理とFOSSA

- Python依存ファイルは[`pi/requirements.txt`](../pi/requirements.txt)です。AIコンテナ内で観測した主要パッケージ版を記載しています。
- PHPソースにComposer依存はなく、`composer.json` / `composer.lock`はありません。PDO MySQL拡張は[`host/Dockerfile`](../host/Dockerfile)で有効化します。
- WebとDBの構成は[`host/compose.yaml`](../host/compose.yaml)、AIコンテナの指定は[`pi/start_safestep.sh`](../pi/start_safestep.sh)にあります。
- 記録済みのFOSSA CLI 3.24.1ローカル解析では、`setuptools@pi`の1プロジェクトと1 source unitを認識しました。当時のmanifestにあった`ncnn`、`numpy`、`opencv-python`、`torch`、`ultralytics`を検出しましたが、各バージョンは`null`で、推移依存グラフはありませんでした。
- この解析結果はrequirements更新前の記録です。現在のmanifestを再解析した結果ではなく、実コンテナの状態やライセンスを確定するものでもありません。GitHub連携への結果アップロードも行っていません。

## 未確認事項

- AIコンテナ内のOS、アーキテクチャ、pip版、全推移依存の導入状況とバージョン。
- Web / DBコンテナの実際のパッチ版、Apacheの実版、イメージdigest。
- OS・システムパッケージを含むコンテナ全体の完全なソフトウェア一覧。
- 稼働時間内にpi-2のカメラ映像を使った検知が成功すること。

上記を更新する場合は、各実機・コンテナから取得した最新情報を環境ごとに記録し、ホストとコンテナの結果を混在させないでください。
