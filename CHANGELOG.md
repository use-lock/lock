# Changelog

## [0.5.0](https://github.com/use-lock/lock/compare/v0.4.0...v0.5.0) (2026-12-11)


### Features

* **api:** user management endpoints ([#54](https://github.com/use-lock/lock/issues/54)) ([14501ba](https://github.com/use-lock/lock/commit/14501ba550e9e7a68c3544191c23f1ff1ef70ec7))
* **api:** user properties and self-service /me endpoint ([#55](https://github.com/use-lock/lock/issues/55)) ([ec7cda0](https://github.com/use-lock/lock/commit/ec7cda0f27a69e84fe7791e8df066205b8d57fe2))
* **console:** manage tenants and their members ([#56](https://github.com/use-lock/lock/issues/56)) ([c4cfc31](https://github.com/use-lock/lock/commit/c4cfc31ac34f8974d792ed8c06e58ba57dd72d20))

## [0.4.0](https://github.com/use-lock/lock/compare/v0.3.1...v0.4.0) (2026-12-11)


### Features

* bind tokens to one active tenant and narrow scopes by tenant roles ([#49](https://github.com/use-lock/lock/issues/49)) ([11c4192](https://github.com/use-lock/lock/commit/11c41925c12aeada054ad3b27537d31442354bf5))
* manage roles, tenant presets and tenant roles through the management API ([#51](https://github.com/use-lock/lock/issues/51)) ([4b7532c](https://github.com/use-lock/lock/commit/4b7532c5cbd5df20c675aae02620582efb70fdd3))
* manage tenants and their members through the management API ([#50](https://github.com/use-lock/lock/issues/50)) ([5d3f265](https://github.com/use-lock/lock/commit/5d3f265573b8c8061c14a1326a850f6d63bd7286))
* tenants, memberships and tenant role kinds ([#48](https://github.com/use-lock/lock/issues/48)) ([82b8484](https://github.com/use-lock/lock/commit/82b8484e15e1d19119a37c5273b8ca22857e0112))

## [0.3.1](https://github.com/use-lock/lock/compare/v0.3.0...v0.3.1) (2026-12-11)


### Bug Fixes

* update dependencies and use-lock/server to 0.3.2 ([#47](https://github.com/use-lock/lock/issues/47)) ([ed3f81e](https://github.com/use-lock/lock/commit/ed3f81e14aff21e40b991079f90e6803561dd3d6))
* update use-lock/server to 0.3.1 ([#38](https://github.com/use-lock/lock/issues/38)) ([0d0c1be](https://github.com/use-lock/lock/commit/0d0c1be9c7310cefc0e7b9edbc5017604a2d7d30))

## [0.3.0](https://github.com/use-lock/lock/compare/v0.2.0...v0.3.0) (2026-11-03)


### Features

* let a realm set its own look ([#36](https://github.com/use-lock/lock/issues/36)) ([3daf91d](https://github.com/use-lock/lock/commit/3daf91d6b98fc303aacf641bdc3146bbd453c73e))

## [0.2.0](https://github.com/use-lock/lock/compare/v0.1.0...v0.2.0) (2026-10-26)


### Features

* set a client's allowed audiences through the management API ([#28](https://github.com/use-lock/lock/issues/28)) ([1255b68](https://github.com/use-lock/lock/commit/1255b68b7fdfc372c3c043464bf2e35b02e87d73))

## 0.1.0 (2026-10-22)


### Features

* export admin auth and management API groups ([#6](https://github.com/use-lock/lock/issues/6)) ([20eec6e](https://github.com/use-lock/lock/commit/20eec6e82787af4b06b0c2c8f5aa0c20ad179a6c))
* expose named OAuth grant schemas for generated clients ([ad081cf](https://github.com/use-lock/lock/commit/ad081cf631bf8a2c825e676b60e2bdd7bd5bb2e5))
* initialize Lock identity provider ([bb913c4](https://github.com/use-lock/lock/commit/bb913c448a6b5582b568ea78f17100432a617f72))
* offer PATCH only for API updates ([1577e45](https://github.com/use-lock/lock/commit/1577e451478baffe14a89c6236fbfd427b4eca9a))
* reorder the realm sidebar and drop its duplicate admin events entry ([72f10ec](https://github.com/use-lock/lock/commit/72f10ec55ca20301b6ceaad6543078a351c226b5))
* replace the Laravel logo with the Lock padlock ([#19](https://github.com/use-lock/lock/issues/19)) ([7b8534d](https://github.com/use-lock/lock/commit/7b8534d876b5047bb66affab6391b3b99abcd69d))
* send security headers and rate limit the management API and account console ([8d7e03e](https://github.com/use-lock/lock/commit/8d7e03e3189f09d9eb036405416963a8958a4b90))
* set client revocation through the management API ([31ac29d](https://github.com/use-lock/lock/commit/31ac29da951d615cb4f9c2e74deb0c4ad39135aa))
* version the API documents with the app release ([145f783](https://github.com/use-lock/lock/commit/145f78359e3d09d01977f2c098842ad95c7f5127))


### Bug Fixes

* grant the console client the Admin and Management API audiences ([6600fc9](https://github.com/use-lock/lock/commit/6600fc9a34981362c8d2cbaa39908c6f11304e20))
* handle release checkouts and generated changelogs ([#4](https://github.com/use-lock/lock/issues/4)) ([872face](https://github.com/use-lock/lock/commit/872facef406ca0760135b2ba556abfadf5e0df63))
* serve the committed OpenAPI documents instead of caching Scramble on deploy ([de547db](https://github.com/use-lock/lock/commit/de547dbecce1c5b8532ca85f1ae66bf989e2175b))
