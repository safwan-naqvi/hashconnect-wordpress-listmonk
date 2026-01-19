# Changelog

All notable changes to HashConnect (WP Listmonk Bridge) will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-01-20

### Added
- **Subscribers**: Full CRUD (Create, Read, Update, Delete) functionality directly within WordPress
- **Subscribers**: Interactive "Edit Subscriber" modal with list management
- **Subscribers**: Real-time list subscription status synchronization
- **Campaigns**: Full CRUD (Create, Read, Update, Delete) functionality directly within WordPress
- **Campaigns**: Complete Campaign Editor with tabs (Campaign, Content, Attributes)
- **Campaigns**: Support for **HTML Templates** and Rich Text editing via WordPress native editor
- **Campaigns**: Real-time campaign controls: Start, Pause, and Cancel actions
- **Campaigns**: Test Email sidebar panel in editor to verify design before sending
- **General**: Real-time data fetching (caching disabled in administration views) for instant feedback

### Fixed
- Subscriber "View" button opening wrong URL (corrected to `/admin/subscribers/ID`)
- Edit modal lists not being pre-checked correctly
- "Unmarshal type error" when updating subscriber lists
- AJAX handlers registration for subscriber management
- Listmonk API list format mismatch during updates
- Data staleness due to aggressive 1-hour caching in admin panels

### Technical
- Added `HC_Campaign_Manager` for centralized campaign management
- Refactored `HC_Listmonk_API` to support cache control for all core methods
- Optimized AJAX data serialization using `FormData` for complex arrays
- Implemented dual-view logic for `campaigns.php` (List vs Editor)

## [1.0.0] - 2026-01-18

### Added
- Initial plugin release
- Basic Listmonk API integration
- WordPress user synchronization
- Campaign management
- List management
- Analytics dashboard
- Import/Export functionality
- WooCommerce integration
- Webhook handling
- Bounce management
- Transactional email support

---

## Version History Notes

### Versioning Guidelines
- **Major version** (X.0.0): Breaking changes or major feature additions
- **Minor version** (0.X.0): New features, backward compatible
- **Patch version** (0.0.X): Bug fixes and minor improvements

### Categories Used
- **Added**: New features
- **Changed**: Changes in existing functionality
- **Deprecated**: Soon-to-be removed features
- **Removed**: Removed features
- **Fixed**: Bug fixes
- **Security**: Security fixes
- **Technical**: Behind-the-scenes improvements

[1.1.0]: https://github.com/safwan-naqvi/hashconnect-wordpress-listmonk/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/safwan-naqvi/hashconnect-wordpress-listmonk/releases/tag/v1.0.0
