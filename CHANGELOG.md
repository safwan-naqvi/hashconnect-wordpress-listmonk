# Changelog

All notable changes to HashConnect (WP Listmonk Bridge) will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Search functionality for subscribers by email or name
- List filtering dropdown to filter subscribers by specific Listmonk lists  
- WordPress user linking indicator showing which subscribers are connected to WP users
- Color-coded status badges for quick visual identification of subscriber states
- Direct "View in Listmonk" links for each subscriber
- API-based pagination for subscribers using Listmonk's native pagination
- List subscription status display showing all lists a subscriber belongs to
- "Clear Filters" button when search or filters are active
- Professional error handling with contextual messages in Analytics page

### Changed
- **BREAKING**: Admin menu name changed from "Listmonk" to "#Connect" for better branding
- Subscribers page now fetches ALL subscribers from Listmonk API instead of only WordPress users
- Subscriber display now shows comprehensive data: ID, email, name, lists, status, creation date
- Analytics page error messages now show user-friendly guidance instead of technical errors
- Analytics page displays helpful "Create Campaign" button when no campaigns exist
- Subscribers pagination now handles unlimited users (was hardcoded to 20)
- Improved table layout with better column organization and data presentation

### Fixed
- Subscribers panel not showing all registered users (was limited to first 20)
- Analytics page showing raw API error "Missing field(s): `id`" 
- No way to search or filter subscribers
- Missing visibility into which lists subscribers belong to
- No indication of WordPress user connection status

### Technical
- Integrated `HC_Listmonk_API::get_subscribers()` for full API data access
- Added SQL query support for advanced subscriber filtering
- Implemented proper API error detection for missing campaigns vs genuine errors
- Added custom CSS for status badges and list display
- Maintained backward compatibility with WordPress user sync functionality

## [1.0.0] - Previous Release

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

[Unreleased]: https://github.com/yourusername/hashconnect/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/yourusername/hashconnect/releases/tag/v1.0.0
