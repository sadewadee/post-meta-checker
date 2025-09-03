# Bug Report Log

This file documents bugs found during development and testing of Post Meta Checker.

## Bug Report Format

Each bug report should follow this format:

### Bug #<ID> - YYYY-MM-DD
- **Issue**: Brief description of the bug
- **Steps to Reproduce**: Clear steps to reproduce the issue
- **Expected**: What should happen
- **Actual**: What actually happens
- **File**: Affected file path and line number
- **Environment**: WordPress version, PHP version, browser
- **Status**: Open/Fixed/Closed
- **Recommendation**: Suggested fix or workaround
- **Severity**: Critical/High/Medium/Low

---

### Bug #001 - 2024-01-01
- **Issue**: Undefined variable $_POST in export and import AJAX handlers
- **Steps to Reproduce**: 
  1. Run PHP linter on post-meta-checker.php
  2. Check lines 275, 276, 302, 303
- **Expected**: No linter errors for $_POST usage
- **Actual**: Linter reports undefined variable errors
- **File**: post-meta-checker.php:275-276, 302-303
- **Environment**: PHP 7.4+, WordPress 6.8+
- **Status**: Fixed
- **Recommendation**: Use isset() checks before accessing $_POST variables
- **Severity**: Medium

**Fix Applied**: Added proper isset() checks for all $_POST variable access in ajax_export_meta() and ajax_import_meta() methods.

---

## Testing Checklist

The following items should be tested before marking any bug as fixed:

### Security Testing
- [ ] Admin-only access verification
- [ ] Nonce validation on all AJAX endpoints
- [ ] Protected meta read-only enforcement
- [ ] Input sanitization testing
- [ ] Capability check bypass attempts

### Functionality Testing
- [ ] Meta loading for all object types (post, user, comment, term)
- [ ] Search and filtering functionality
- [ ] Export/import operations
- [ ] REST API detection and fallback
- [ ] Settings page functionality

### Compatibility Testing
- [ ] Block Editor compatibility
- [ ] Classic Editor compatibility
- [ ] Various WordPress themes
- [ ] Common security plugins
- [ ] Different PHP versions (7.4+)
- [ ] Different WordPress versions (6.8+)

### UI/UX Testing
- [ ] Responsive design on mobile devices
- [ ] Keyboard navigation accessibility
- [ ] Screen reader compatibility
- [ ] High contrast mode support
- [ ] Print stylesheet functionality

### Performance Testing
- [ ] Large meta datasets (100+ keys)
- [ ] Search performance with many results
- [ ] AJAX request response times
- [ ] Memory usage with complex meta values

---

## Known Limitations

### Current Limitations (Not Bugs)
1. **Single Object Type**: Currently only supports post meta in UI (user, comment, term endpoints exist but UI not implemented)
2. **No Bulk Operations**: No bulk edit or delete functionality (by design for security)
3. **JSON Import Validation**: Limited validation of imported JSON structure
4. **Large Value Display**: Very large meta values may cause UI performance issues

### Future Enhancements
1. Add support for user, comment, and term meta in UI
2. Implement bulk export for multiple objects
3. Add meta value type detection and validation
4. Implement meta key suggestions based on registered meta
5. Add meta value history/versioning

---

## Bug Reporting Guidelines

### For Developers
1. Always include exact WordPress and PHP versions
2. Provide minimal reproduction steps
3. Include relevant error logs
4. Test with default theme and no other plugins if possible
5. Check browser console for JavaScript errors

### For Users
1. Report bugs through WordPress plugin support forums
2. Include plugin version and WordPress version
3. Describe expected vs actual behavior
4. Mention any error messages seen
5. List other active plugins that might conflict

---

## Testing Environment Setup

### Recommended Test Environment
- WordPress 6.8+ (latest stable)
- PHP 7.4, 8.0, 8.1, 8.2 (test multiple versions)
- Default WordPress theme (Twenty Twenty-Four)
- No other plugins active (for isolation testing)
- Debug mode enabled (`WP_DEBUG = true`)

### Security Plugin Testing
Test with common security plugins that may disable REST API:
- Wordfence Security
- iThemes Security
- All In One WP Security
- Sucuri Security

### Browser Testing
Test on major browsers:
- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)