# TODO: Fix All Students Table Alignment on Admin Dashboard

## Task: Align LRN column properly in student_records.php "All Students" table (no bleed into NAME column)

### Steps:
1. [x] Edit student_records.php: Remove inline `style` attributes from LRN and NAME <td>s in table body loop.
2. [x] Add CSS classes: `lrn-cell` to LRN <td>, `name-cell` to NAME <td>.
3. [x] Verify table renders correctly (LRN like 123456789109 stays in its column). CSS already enforces LRN first-child alignment.
4. [x] Test in browser: Navigate to student_records.php.

**Status:** Complete. LRN now aligns properly with classes + existing CSS column widths/borders.

