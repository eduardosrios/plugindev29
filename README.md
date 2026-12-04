# StudioCrest

StudioCrest is a WordPress plugin in development for agencies that want a branded, simpler administration experience for their clients.

Its purpose is to bring agency identity, client navigation, login presentation and reusable configuration together in one product.

## Development status

The repository contains an executable development build with native configuration storage, protected agency management and the selected branding, navigation, login, dashboard, mail, public-page and portability modules. Their remaining integrated workflows and release validation are still in progress. Activation, native settings persistence and lifecycle behavior have focused evidence on PHP 8.3.35 and WordPress 7.1.5; this does not establish final feature acceptance.

Focused core checks cover protected and delegated native saves, stale-revision rejection, two competing writers, explicit blank and inherited role/user values, authority locking, deactivation retention, idempotent activation and owned-lock release through the native fatal handler. The current development build passes the full WordPress coding standard and complete Plugin Check with reviewed custom-helper metadata. These checks do not establish every module workflow or final package acceptance.

Navigation editing now has bounded Sidebar menu and Admin bar collections with progressive scrollbar enhancement and native overflow fallback. Integrated interaction and responsive acceptance are still in progress.

There is no published stable release or final installable package yet. Release-specific features and installation guidance will follow the tested product.

## Author and support

StudioCrest is maintained by **Eduardo Silveira Rios**, known as **webdesigntrade**.

For product questions, use the [author's support profile](https://codecanyon.net/user/webdesigntrade). Do not post passwords, purchase codes or private site information in public discussions.

For security concerns, follow [SECURITY.md](SECURITY.md).

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) before submitting a change. Participation follows the [Code of Conduct](CODE_OF_CONDUCT.md). The current contributor record is in [CONTRIBUTORS.md](CONTRIBUTORS.md).

## License

StudioCrest follows split licensing. Original PHP and integrated HTML are licensed under GPL version 2 or any later version. Original non-GPL assets and third-party components retain their applicable terms.

See [LICENSE.txt](LICENSE.txt), [GPL-NOTICE.txt](GPL-NOTICE.txt) and the [full GPL version 2 text](LICENSE-GPL-2.0.txt) for the licensing boundaries.
