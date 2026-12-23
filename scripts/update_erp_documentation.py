from pathlib import Path

from docx import Document
from docx.enum.text import WD_BREAK
from docx.shared import Inches, Pt


ROOT = Path(__file__).resolve().parents[1]
DOCX = ROOT / "Medical_Store_Management_System_Documentation.docx"
MD = ROOT / "WEBSITE_DOCUMENTATION.md"
MARKER = "Commercial Pharmacy ERP Upgrade Addendum"


def remove_existing_addendum(document: Document) -> None:
    start_index = None
    for index, paragraph in enumerate(document.paragraphs):
        if paragraph.text.strip() == MARKER:
            start_index = index
            break

    if start_index is None:
        return

    body = document._body._element
    paragraph_elements = {id(p._element): i for i, p in enumerate(document.paragraphs)}
    remove = False
    for child in list(body):
        if id(child) in paragraph_elements and paragraph_elements[id(child)] == start_index:
            remove = True
        if remove:
            body.remove(child)


def add_bullet(document: Document, text: str) -> None:
    document.add_paragraph(text, style="List Bullet")


def add_table(document: Document, headers: list[str], rows: list[list[str]]) -> None:
    table = document.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    header_cells = table.rows[0].cells
    for idx, header in enumerate(headers):
        run = header_cells[idx].paragraphs[0].add_run(header)
        run.bold = True

    for row in rows:
        cells = table.add_row().cells
        for idx, value in enumerate(row):
            cells[idx].text = value

    document.add_paragraph()


def update_docx() -> None:
    document = Document(DOCX)
    remove_existing_addendum(document)

    document.add_page_break()
    title = document.add_paragraph()
    run = title.add_run(MARKER)
    run.bold = True
    run.font.size = Pt(20)

    subtitle = document.add_paragraph()
    subtitle.add_run("Update date: 03 July 2026").italic = True

    document.add_paragraph(
        "This addendum documents the commercial pharmacy ERP upgrade added to the existing PHP, MySQLi, Bootstrap 5, DataTables, and XAMPP application. The upgrade keeps the original authentication, sessions, CSRF protection, dashboard, sidebar, reports, dark mode, and DataTables behavior intact while extending the system with supplier, purchase, customer, and GST billing workflows."
    )

    document.add_heading("Implemented ERP Modules", level=1)
    for item in [
        "Supplier Management: supplier list, add, edit, profile view, soft delete, duplicate checking, purchase history, outstanding balance, last purchase date, status filters, DataTables export, print, and store ownership validation.",
        "Purchase Management: purchase list, new purchase, transactional save, view, metadata edit, soft delete with stock reversal, print view, purchase return placeholder, purchase reports, supplier selection, invoice fields, medicine auto-create, batch create/update, stock increase, GST, discount, taxable amount, tax amount, round off, and grand total.",
        "Customer Management: customer list, add, edit, profile view, soft delete, customer search, sales history, outstanding balance, credit fields, responsive UI, and credit sales placeholder.",
        "GST Billing Upgrade: sales billing now supports customer selection, GST number, HSN, GST percentage, discount percentage, taxable amount, tax amount, CGST, SGST, IGST, round off, and grand total while preserving the existing stock reduction flow.",
        "Medicine Master Upgrade: HSN code and GST percentage can now be maintained directly in medicine add, edit, and list screens.",
    ]:
        add_bullet(document, item)

    document.add_heading("Files Added", level=1)
    add_table(
        document,
        ["Area", "Files"],
        [
            ["Suppliers", "modules/suppliers/list.php, add.php, edit.php, view.php, delete.php, _form.php"],
            ["Customers", "modules/customers/list.php, add.php, edit.php, view.php, delete.php, _form.php"],
            ["Purchases", "modules/purchases/list.php, new.php, save.php, view.php, edit.php, delete.php, print.php, return.php, reports.php"],
            ["Shared helper", "modules/erp_helpers.php"],
            ["Migration", "migrations/20260703_commercial_pharmacy_erp.sql"],
        ],
    )

    document.add_heading("Files Modified", level=1)
    for item in [
        "sidebar.php: replaced planned placeholder links with real supplier, purchase, customer, and report routes.",
        "modules/sales/new.php, save_sale.php, view.php, fetch_batches.php: upgraded billing with customer and GST fields while preserving stock validation.",
        "modules/medicines/add.php, edit.php, list.php: added HSN code and GST percentage support.",
    ]:
        add_bullet(document, item)

    document.add_heading("Database Changes", level=1)
    add_table(
        document,
        ["Change", "Details"],
        [
            ["New tables", "suppliers, customers, purchases, purchase_items"],
            ["Medicine columns", "hsn_code, gst_percent"],
            ["Sales columns", "customer_id, gst_number, subtotal, discount_amount, taxable_amount, tax_amount, round_off, grand_total"],
            ["Sales item columns", "hsn_code, gst_percent, discount_percent, taxable_amount, tax_amount, cgst_amount, sgst_amount, igst_amount"],
            ["Indexes and keys", "Store-scoped indexes, supplier/customer lookup indexes, purchase date indexes, and foreign keys for store isolation."],
        ],
    )

    document.add_heading("Important New Routes", level=1)
    add_table(
        document,
        ["Module", "Route"],
        [
            ["Supplier List", "modules/suppliers/list.php"],
            ["Add Supplier", "modules/suppliers/add.php"],
            ["Customer List", "modules/customers/list.php"],
            ["Add Customer", "modules/customers/add.php"],
            ["Purchase List", "modules/purchases/list.php"],
            ["New Purchase", "modules/purchases/new.php"],
            ["Purchase Reports", "modules/purchases/reports.php"],
            ["Purchase Return Placeholder", "modules/purchases/return.php"],
        ],
    )

    document.add_heading("Inventory and Transaction Logic", level=1)
    for item in [
        "Purchase save uses a database transaction so purchase header, purchase items, medicine creation, batch creation/update, stock increase, and supplier balance changes commit together.",
        "Existing batches are matched by store, medicine, batch number, and expiry date to avoid duplicate batches.",
        "Purchase deletion is a soft delete and reverses the stock quantity added by the purchase items.",
        "Sales still reduce stock server-side after checking store ownership and available batch quantity.",
    ]:
        add_bullet(document, item)

    document.add_heading("Testing and Verification Completed", level=1)
    for item in [
        "Ran PHP syntax checks across all PHP files with C:\\xampp\\php\\php.exe -l.",
        "Applied the migration to the local medical_store_master database.",
        "Verified that suppliers, customers, purchases, and purchase_items tables exist.",
        "Verified that new GST columns exist in medicines, sales, and sales_items.",
        "Verified sidebar links no longer point to the old planned module placeholders.",
    ]:
        add_bullet(document, item)

    document.add_heading("Updated Limitations", level=1)
    for item in [
        "Purchase return is currently a placeholder screen; full debit note and supplier return posting can be added next.",
        "Role permission enforcement beyond the existing role column is still pending.",
        "Audit logs and stock adjustment history are still pending.",
        "Manual browser CRUD testing should be completed before production use.",
    ]:
        add_bullet(document, item)

    document.save(DOCX)


def update_markdown() -> None:
    text = MD.read_text(encoding="utf-8")
    marker = f"## {MARKER}"
    if marker in text:
        text = text[: text.index(marker)].rstrip() + "\n\n"
    else:
        text = text.rstrip() + "\n\n"

    text += f"""## {MARKER}

Update date: 03 July 2026

The application has been upgraded from a basic medical store system into a broader pharmacy ERP while preserving existing authentication, sessions, CSRF protection, sidebar, navbar, dashboard, reports, dark mode, and DataTables behavior.

### Implemented ERP Modules

- Supplier Management: list, add, edit, profile view, soft delete, duplicate checking, purchase history, outstanding balance, last purchase date, status filters, DataTables export, print, and store ownership validation.
- Purchase Management: list, new purchase, transactional save, view, metadata edit, soft delete with stock reversal, print, purchase return placeholder, purchase reports, medicine auto-create, batch create/update, stock increase, GST, discount, taxable amount, tax amount, round off, and grand total.
- Customer Management: list, add, edit, profile view, soft delete, search, sales history, outstanding balance, credit fields, responsive UI, and credit sales placeholder.
- GST Billing: customer selection, GST number, HSN, GST %, discount %, taxable amount, tax amount, CGST, SGST, IGST, round off, and grand total.
- Medicine Master: HSN code and GST percentage fields added to add, edit, and list screens.

### Files Added

- `modules/suppliers/list.php`, `add.php`, `edit.php`, `view.php`, `delete.php`, `_form.php`
- `modules/customers/list.php`, `add.php`, `edit.php`, `view.php`, `delete.php`, `_form.php`
- `modules/purchases/list.php`, `new.php`, `save.php`, `view.php`, `edit.php`, `delete.php`, `print.php`, `return.php`, `reports.php`
- `modules/erp_helpers.php`
- `migrations/20260703_commercial_pharmacy_erp.sql`

### Files Modified

- `sidebar.php`
- `modules/sales/new.php`
- `modules/sales/save_sale.php`
- `modules/sales/view.php`
- `modules/sales/fetch_batches.php`
- `modules/medicines/add.php`
- `modules/medicines/edit.php`
- `modules/medicines/list.php`

### Database Changes

- New tables: `suppliers`, `customers`, `purchases`, `purchase_items`
- Medicine GST fields: `hsn_code`, `gst_percent`
- Sales GST fields: `customer_id`, `gst_number`, `subtotal`, `discount_amount`, `taxable_amount`, `tax_amount`, `round_off`, `grand_total`
- Sales item GST fields: `hsn_code`, `gst_percent`, `discount_percent`, `taxable_amount`, `tax_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`
- Added store-scoped indexes, lookup indexes, purchase date indexes, and foreign keys.

### New Routes

- Supplier List: `modules/suppliers/list.php`
- Add Supplier: `modules/suppliers/add.php`
- Customer List: `modules/customers/list.php`
- Add Customer: `modules/customers/add.php`
- Purchase List: `modules/purchases/list.php`
- New Purchase: `modules/purchases/new.php`
- Purchase Reports: `modules/purchases/reports.php`
- Purchase Return Placeholder: `modules/purchases/return.php`

### Testing Completed

- PHP syntax checks passed for all PHP files.
- Migration applied successfully to `medical_store_master`.
- Verified new ERP tables and GST columns exist.
- Verified sidebar links point to real module pages instead of old planned placeholders.

### Remaining Limitations

- Purchase return is currently a placeholder screen.
- Role permission enforcement beyond the existing role column is still pending.
- Audit logs and stock adjustment history are still pending.
- Manual browser CRUD testing should be completed before production use.
"""
    MD.write_text(text, encoding="utf-8")


if __name__ == "__main__":
    update_docx()
    update_markdown()
