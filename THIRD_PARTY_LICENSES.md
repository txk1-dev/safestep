# Third-Party Software and License Inventory

This inventory distinguishes SafeStep AI's own license from licenses declared
by third-party components. It reflects the repository and the Raspberry Pi /
container observations recorded in [`docs/runtime-environment.md`](docs/runtime-environment.md) as of 2026-12-19.
It is a technical inventory, not legal advice or a determination of license
compliance.

Versions, dependency relationships, and licenses are separate facts. A
package's installed version does not prove its license, and a license found
by FOSSA does not prove the full runtime inventory.

## SafeStep AI license

The root [`LICENSE`](LICENSE) applies the MIT License to this project. It does
not replace or relicense third-party software, model files, or container
contents.

## Python runtime and dependencies

The AI process uses the digest-pinned Ultralytics image selected by
[`pi/start_safestep.sh`](pi/start_safestep.sh) by default. pi-2 has since
built a local derivative of that image with NCNN. The package versions below
were reported by `pip show` / `importlib.metadata` inside the AI containers;
the pi-2 NCNN version was verified separately in its derived image. These
observations are not all requirements pins in the repository.

| Distribution | Observed version | Dependency relationship and use |
| --- | --- | --- |
| `ultralytics` | `8.4.203` (pi-1 and pi-2) | Direct dependency of `safestep_run.py`; YOLO detection and tracking. |
| `opencv-python-headless` | `5.0.0.93` (pi-1 and pi-2) | Transitive dependency of Ultralytics; provides `cv2`, also imported by `camera_test.py`. |
| `numpy` | `2.3.5` (pi-1 and pi-2) | Imported by `model_ncnn.py`; also required by several AI packages. Host Python environments separately report `numpy 2.2.4`. |
| `torch` | `2.15.0+cpu` (pi-1 and pi-2) | Imported by `model_ncnn.py`; also required by Ultralytics. |
| `torchvision` | `0.29.2+cpu` (pi-1 and pi-2) | Transitive dependency of Ultralytics; not directly imported by repository Python code. |
| `ultralytics-thop` | `2.2.5` (pi-1 and pi-2) | Transitive dependency of Ultralytics. |
| `ncnn` | `1.0.20261020` (pi-1 and pi-2 derived image) | Required by the NCNN-format model backend used through Ultralytics; also imported by the separate `model_ncnn.py` helper. |

The repository's [`pi/requirements.txt`](pi/requirements.txt) records the
observed AI-container versions and uses `opencv-python-headless`, matching the
installed distribution. It pins `ncnn`, observed on pi-1 and installed on
pi-2 in a locally built derivative of the digest-pinned base image. This file
is a versioned dependency inventory, not a complete lockfile for recreating
either device's runtime.

The container metadata recorded in [`docs/runtime-environment.md`](docs/runtime-environment.md) lists additional
transitive requirements, including `matplotlib`, `nvidia-ml-py`, `pillow`,
`polars`, `psutil`, `requests`, `filelock`, `fsspec`, `jinja2`, `networkx`,
`setuptools`, `sympy`, `typing-extensions`, `portalocker`, and `tqdm`. Those
`Requires` entries do not prove that every item was installed in both
containers. Their installed versions and exact distribution licenses were
not captured, so this inventory does not make claims about them.

The host-side `alarm_player.py` and `safestep_agent.py` use Python's standard
library. Packages such as `picamera2 0.3.39`, `pygame 2.6.1`, and `av 14.2.0`
are present in the host environment but are not imported by those scripts.
Do not treat every package in a host `pip list` as a SafeStep dependency.

### Python license evidence

| Component | License information and reference | Attribution / verification notes |
| --- | --- | --- |
| Ultralytics `8.4.203` | AGPL-3.0-only; [versioned upstream LICENSE](https://github.com/ultralytics/ultralytics/blob/v8.4.203/LICENSE) | The upstream repository contains the AGPL version 3 text. The installed container's complete notices were not inventoried. |
| OpenCV Python headless `5.0.0.93` | Package metadata reports Apache-2.0; [versioned PyPI project](https://pypi.org/project/opencv-python-headless/5.0.0.93/) and [OpenCV upstream LICENSE](https://github.com/opencv/opencv/blob/4.x/LICENSE) | Exact license/NOTICE files present in the installed wheel were not inspected. OpenCV distributions may include separately licensed components. |
| NumPy `2.3.5` | BSD-3-Clause; [NumPy 2.3 license](https://numpy.org/doc/2.3/license.html) | NumPy distributions identify bundled components with their own license terms; consult the package's license notices when redistributing. |
| PyTorch `2.15.0+cpu` | Installed metadata reports `Apache-2.0 AND Apache-2.0 WITH LLVM-exception AND BSD-2-Clause AND BSD-3-Clause AND BSL-1.0 AND ISC AND MIT AND Zlib`; [upstream LICENSE at v2.15.0](https://github.com/pytorch/pytorch/blob/v2.15.0/LICENSE) | The expression includes licenses for bundled components; retain the corresponding notices for the binary distribution. |
| torchvision `0.29.2+cpu` | BSD-3-Clause; [upstream LICENSE at v0.29.2](https://github.com/pytorch/vision/blob/v0.29.2/LICENSE) | The upstream versioned license is BSD 3-Clause; the precise wheel's bundled notices were not inventoried. |
| ultralytics-thop `2.2.5` | Package metadata reports AGPL-3.0; [versioned PyPI project](https://pypi.org/project/ultralytics-thop/2.2.5/) | The exact SPDX variant and installed package license files were not independently inspected. |
| NCNN `1.0.20261020` | BSD-3-Clause for NCNN; [upstream license and third-party notices](https://github.com/Tencent/ncnn/blob/master/LICENSE.txt) and [versioned PyPI project](https://pypi.org/project/ncnn/1.0.20261020/) | NCNN's distribution lists bundled components under other licenses, including zlib and BSD variants. The installed wheel's complete notices were not inspected. |
| Python 3.13 runtime | PSF-2.0; [Python 3.13 license information](https://docs.python.org/3.13/license.html) | Python 3.13 is inferred from the container's package path; the exact interpreter patch version was not captured. |

## Web, JavaScript, database, and container components

| Component | Version / source in this repository | License and reference | Status |
| --- | --- | --- | --- |
| Chart.js | `4.4.8`, loaded from jsDelivr by `host/host/index.php` and `report.php` | MIT; [LICENSE at v4.4.8](https://github.com/chartjs/Chart.js/blob/v4.4.8/LICENSE.md) | CDN dependency; no Chart.js source or notice file is vendored in this repository. |
| PHP | `php:8.3-apache-bookworm` base image | PHP License 3.01 (`PHP-3.01`) for PHP 8.3; [upstream LICENSE](https://github.com/php/php-src/blob/PHP-8.3/LICENSE) | PHP patch version and image digest are not pinned here. |
| PDO MySQL | Enabled by `docker-php-ext-install pdo_mysql` in `host/Dockerfile` | PHP 8.3 source license; [PHP license information](https://www.php.net/license/) | No Composer-managed PHP package is used. The exact extension build and bundled driver inventory were not captured. |
| Apache HTTP Server | Included in `php:8.3-apache-bookworm` | Apache-2.0; [Apache HTTP Server license](https://httpd.apache.org/docs/2.4/license.html) | Exact Apache package version and image digest are unconfirmed. |
| Debian Bookworm packages | Base of the PHP/Apache image | Multiple package-specific licenses; [Debian license information](https://www.debian.org/legal/licenses/) | Complete image package list and copyright files were not collected. |
| MariaDB Server | Compose image tag `mariadb:11.4` | GPL-2.0-only for MariaDB Server; [MariaDB licensing FAQ](https://mariadb.com/docs/general-resources/community/community/faq/licensing-questions/licensing-faq) | Exact image digest, patch version, and bundled package notices are unconfirmed. MariaDB documentation describes LGPL-2.1-or-later client libraries in some configurations; the exact image contents must be checked before redistribution. |
| Docker Engine | Required deployment tooling; version not pinned in this repository | Apache-2.0 in the [Moby upstream LICENSE](https://github.com/moby/moby/blob/master/LICENSE) | External host software, not a component vendored in this repository. |
| Docker Compose | Required deployment tooling; version not pinned in this repository | Apache-2.0 in the [Compose upstream LICENSE](https://github.com/docker/compose/blob/main/LICENSE) | External host software, not a component vendored in this repository. |

The Web image is built locally from the PHP base image; Compose does not specify
a digest for it. The MariaDB image is specified by a mutable series tag, not a
digest. The AI image is pinned by digest, but its complete OS-level package and
license inventory was not collected.

## Model and other bundled assets

`pi/yolo26n_ncnn_model/metadata.yaml` identifies a YOLO26n model, names
Ultralytics as author, reports metadata version `8.4.203`, and declares
`AGPL-3.0 License`. This is the model metadata's declaration for the model
artifacts (`model.ncnn.bin` and `model.ncnn.param`); it is distinct from the
Ultralytics Python package license. The value `8.4.203` is also observed as
the installed Ultralytics package version, but one value does not independently
prove the version or licensing of the other artifact.

The metadata says the model was trained using the COCO dataset configuration.
The provenance and licensing of the converted weights and the relevant
training data have not been independently verified. The repository contains
the metadata declaration but no separate model license text or attribution
notice. `pi/warning_audio/alert.wav` is included, but its source, version, and
license are unconfirmed.

## License and redistribution considerations

These are identification points for further review, not legal conclusions:

- **MIT:** preserve the copyright notice and license when redistributing the
  covered component.
- **Apache-2.0:** include the license, retain applicable notices, and preserve
  any upstream `NOTICE` material that applies. Mark modified files when
  distributing modified copies.
- **BSD variants:** preserve the applicable copyright notice, conditions, and
  disclaimer; observe restrictions on using contributor names for endorsement.
- **GPL-2.0 / LGPL:** the terms depend on what software or libraries are
  actually distributed and how they are combined. The database runs as a
  separate service, but distribution of its image and any bundled client
  libraries still requires review.
- **AGPL-3.0:** distribution of covered software and operation of a modified
  covered program for network users can trigger source and notice obligations
  under the license. The presence of an AGPL component does not by itself
  change the license of every independent project component.

The repository root contains SafeStep AI's own MIT `LICENSE`; it does not
contain a complete set of third-party `LICENSE` or `NOTICE` files. Before
redistributing containers, model files, or a combined product, collect the
notices from the exact artifacts and review the obligations with qualified
counsel.

## FOSSA results and limits

The recorded local run predates the current requirements update. It used
FOSSA CLI 3.24.1 on 2026-12-19 with
`fossa analyze --output`. It discovered one
`setuptools@pi` project and one source unit, with five direct dependencies:
`ncnn`, `numpy`, `opencv-python`, `torch`, and `ultralytics` from the earlier
manifest. The output had
`version: null` for each and no transitive dependency graph.

This was local output; results were not uploaded to FOSSA, and the connected
GitHub integration was not run. The scan reflects the earlier manifest, not
the current per-device container state. It did not establish the license or
contents of the Docker images, system packages, model weights, or the audio
asset. In particular, the earlier `opencv-python` entry differed from the
installed headless distribution, and the scan predates installation of NCNN
in pi-2's derived image. FOSSA results alone do not establish legal compliance
or prove that undetected components are unused.
