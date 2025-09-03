# Changelog

All notable changes to Post Meta Checker will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- Perbaikan tampilan meta value untuk user meta, comment meta, dan term meta
- Penambahan validasi ID yang lebih ketat di penangan AJAX
- Peningkatan struktur data meta yang dikembalikan
- Penanganan kesalahan yang lebih baik untuk ID yang tidak valid
- Perbaikan masalah serialisasi nilai meta

### Removed
- Menghapus kolom "Value" yang redundan dari tabel meta
- Menghapus tombol copy header dari header tabel
- Menyederhanakan antarmuka menjadi 4 kolom: Meta Key, Single Value, Multiple Values, Status

## [1.0.3] - 2025-01-24

### Fixed
- Fixed duplicate Comment Meta Checker issue on comment pages
- Meta type dropdown now shows only the appropriate option based on page context
- Removed ability to switch between meta types on specific context pages (comment, user, term)
- Hidden meta type selector when only one option is available
- Improved context-aware UI behavior to prevent user confusion

## [1.0.2] - 2025-01-24

### Added
- Multi-context support: Plugin sekarang berfungsi di halaman edit comment dan user profile
- Dynamic title system: Judul otomatis berubah berdasarkan konteks (Post/User/Comment/Term Meta Checker)
- Copy functionality: Tombol copy untuk meta key dan value dengan fallback untuk browser lama
- Enhanced meta analysis: Kolom "Single Value" dan "Multiple Values" untuk analisis perbedaan get_meta($key, true) vs get_meta($key, false)
- Smart context detection: Otomatis mendeteksi tipe meta dari atribut data HTML

### Changed
- AJAX endpoints now return detailed meta information with raw_values, single_value, multiple_values, count, is_single, and processed_value
- JavaScript updated to handle new data format with backward compatibility
- UI enhanced with responsive copy buttons and improved table layout

### Fixed
- Empty display issue on comment and user profile pages
- Meta data format inconsistencies across different object types
- JavaScript variable naming conflicts and scope issues
- CSS styling issues for new UI elements

## [1.0.1] - 2025-01-24

### Fixed
- Menurunkan requirement WordPress dari 6.8 ke 5.0 untuk kompatibilitas yang lebih luas
- Memperbaiki masalah aktivasi plugin pada instalasi WordPress lama

## [1.0.0] - 2024-01-01

### Added
- Initial plugin implementation with WordPress header compliance
- AJAX-first architecture with admin-ajax endpoints for all meta operations
- Meta box integration for Block Editor and Classic Editor compatibility
- Comprehensive meta support for post, user, comment, and term objects
- Security-focused admin-only access with `manage_options` capability checks
- Protected meta handling with read-only display for underscore-prefixed keys
- Modern responsive UI with search, filtering, and accessibility features
- Export functionality for meta data in JSON format
- Import functionality with validation and existing-key-only updates
- REST API detection and automatic fallback to admin-ajax when unavailable
- Settings page with force AJAX-only mode option
- Internationalization support with text domain and POT file
- WordPress Coding Standards (WPCS) compliance
- Comprehensive documentation in docs/Readme.md
- jQuery-based interactive UI with debounced search
- Nonce verification for all AJAX requests
- Input sanitization using WordPress `sanitize_meta()` function
- Metadata existence checking to prevent accidental key creation
- Modern CSS styling with responsive design and accessibility features
- File structure following WordPress plugin best practices

### Security
- Admin-only access restriction using capability checks
- CSRF protection with WordPress nonces for all AJAX endpoints
- Input sanitization and validation for all user inputs
- Protected meta read-only enforcement
- No meta creation/deletion functionality to prevent data loss
- Proper escaping of output data to prevent XSS

### Technical
- Plugin constants definition for version and paths
- Class-based architecture with static methods
- Proper WordPress hooks integration
- Asset enqueuing with version control
- Localization script data for JavaScript
- Error handling and user feedback systems
- Cross-browser compatibility
- Print and high-contrast media query support