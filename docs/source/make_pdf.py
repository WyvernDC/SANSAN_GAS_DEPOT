"""Builds the San-San Gas Depot requirements and proposed-system document as a PDF."""
import sys
from reportlab.lib.pagesizes import A4, landscape
from reportlab.platypus import NextPageTemplate
from erd import ERDFlowable
from reportlab.lib.units import mm
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (BaseDocTemplate, PageTemplate, Frame, Paragraph, Spacer, Table,
                                TableStyle, PageBreak, CondPageBreak, KeepTogether, ListFlowable, ListItem)
from reportlab.platypus.tableofcontents import TableOfContents

OUT = sys.argv[1]
F = "C:/Windows/Fonts/"
pdfmetrics.registerFont(TTFont("Body", F + "times.ttf"))
pdfmetrics.registerFont(TTFont("Body-Bold", F + "timesbd.ttf"))
pdfmetrics.registerFont(TTFont("Body-Italic", F + "timesi.ttf"))
pdfmetrics.registerFont(TTFont("Body-BoldItalic", F + "timesbi.ttf"))
pdfmetrics.registerFontFamily("Body", normal="Body", bold="Body-Bold", italic="Body-Italic", boldItalic="Body-BoldItalic")
pdfmetrics.registerFont(TTFont("Sans", F + "arial.ttf"))
pdfmetrics.registerFont(TTFont("Sans-Bold", F + "arialbd.ttf"))
pdfmetrics.registerFontFamily("Sans", normal="Sans", bold="Sans-Bold", italic="Sans", boldItalic="Sans-Bold")

INK = colors.HexColor("#2B1709")
FLAME = colors.HexColor("#C9520D")
TINT = colors.HexColor("#FFF1E6")
LINE = colors.HexColor("#E4CDBB")

body = ParagraphStyle("body", fontName="Body", fontSize=12, leading=18, alignment=TA_JUSTIFY, textColor=INK, spaceAfter=8, firstLineIndent=24)
body_flat = ParagraphStyle("bodyflat", parent=body, firstLineIndent=0)
h1 = ParagraphStyle("h1", fontName="Sans-Bold", fontSize=15, leading=20, textColor=INK, spaceBefore=6, spaceAfter=10)
h2 = ParagraphStyle("h2", fontName="Sans-Bold", fontSize=12.5, leading=17, textColor=FLAME, spaceBefore=10, spaceAfter=6, keepWithNext=1)
h3 = ParagraphStyle("h3", fontName="Sans-Bold", fontSize=11.5, leading=16, textColor=INK, spaceBefore=6, spaceAfter=4, keepWithNext=1)
bullet = ParagraphStyle("bullet", parent=body, firstLineIndent=0, spaceAfter=4)
caption = ParagraphStyle("caption", fontName="Sans-Bold", fontSize=10, leading=13, textColor=INK, spaceBefore=6, spaceAfter=5, keepWithNext=1)
note = ParagraphStyle("note", fontName="Body-Italic", fontSize=10.5, leading=14, textColor=colors.HexColor("#6B4E3A"), spaceAfter=10)
cell = ParagraphStyle("cell", fontName="Sans", fontSize=9.5, leading=12.5, textColor=INK)
cell_b = ParagraphStyle("cellb", parent=cell, fontName="Sans-Bold")
cell_h = ParagraphStyle("cellh", parent=cell, fontName="Sans-Bold", textColor=colors.white)
cover_title = ParagraphStyle("ct", fontName="Sans-Bold", fontSize=24, leading=30, textColor=INK, alignment=TA_CENTER)
cover_sub = ParagraphStyle("cs", fontName="Sans", fontSize=13, leading=18, textColor=FLAME, alignment=TA_CENTER)
cover_row = ParagraphStyle("cr", fontName="Body", fontSize=12.5, leading=19, textColor=INK)


class Doc(BaseDocTemplate):
    def __init__(self, filename, **kw):
        super().__init__(filename, **kw)
        frame = Frame(self.leftMargin, self.bottomMargin, self.width, self.height, id="f")
        lw, lh = landscape(A4)
        land = Frame(18 * mm, 22 * mm, lw - 36 * mm, lh - 36 * mm, id="land")
        self.addPageTemplates([PageTemplate(id="p", frames=[frame], onPage=self.decorate),
                               PageTemplate(id="land", frames=[land], onPage=self.decorate, pagesize=(lw, lh))])

    def decorate(self, canvas, doc):
        if doc.page == 1:
            return
        canvas.saveState()
        canvas.setFont("Sans", 9)
        canvas.setFillColor(colors.HexColor("#7C5B45"))
        canvas.drawString(doc.leftMargin, 12 * mm, "San-San Gas Depot Sales and Inventory System")
        pw = canvas._pagesize[0]
        canvas.drawRightString(pw - doc.rightMargin, 12 * mm, str(doc.page))
        canvas.setStrokeColor(LINE)
        canvas.line(doc.leftMargin, 16 * mm, pw - doc.rightMargin, 16 * mm)
        canvas.restoreState()

    def afterFlowable(self, flowable):
        if isinstance(flowable, Paragraph) and flowable.style.name in ("h1", "h2"):
            level = 0 if flowable.style.name == "h1" else 1
            text = flowable.getPlainText()
            key = "h%d" % id(flowable)
            self.canv.bookmarkPage(key)
            self.notify("TOCEntry", (level, text, self.page, key))


def P(text, style=body):
    return Paragraph(text, style)


def bullets(items, style=bullet):
    return ListFlowable([ListItem(Paragraph(t, style), leftIndent=18, value="circle") for t in items],
                        bulletType="bullet", start="\u2022", leftIndent=18, bulletFontName="Sans", bulletFontSize=9)


def numbered(items):
    return ListFlowable([ListItem(Paragraph(t, bullet), leftIndent=22) for t in items],
                        bulletType="1", bulletFormat="%s.", leftIndent=22, bulletFontName="Body", bulletFontSize=12)


def table(header, rows, widths, title=None, first_bold=True):
    data = [[Paragraph(h, cell_h) for h in header]]
    for r in rows:
        data.append([Paragraph(str(c), cell_b if (i == 0 and first_bold) else cell) for i, c in enumerate(r)])
    t = Table(data, colWidths=widths, repeatRows=1)
    t.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), FLAME),
        ("ROWBACKGROUNDS", (0, 1), (-1, -1), [colors.white, TINT]),
        ("GRID", (0, 0), (-1, -1), 0.5, LINE),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("TOPPADDING", (0, 0), (-1, -1), 5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 6),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
    ]))
    return ([Paragraph(title, caption)] if title else []) + [t, Spacer(1, 10)]


story = []
W = A4[0] - 50 * mm  # usable width

# ---------------- Cover ----------------
story += [Spacer(1, 40 * mm), P("San-San Gas Depot", cover_sub), Spacer(1, 4),
          P("Sales and Inventory System", cover_title), Spacer(1, 6),
          P("Requirements Specification and Proposed System", cover_sub), Spacer(1, 30 * mm)]
cover = [
    ("System", "San-San Gas Depot Sales and Inventory System"),
    ("Company", "San-San Gas Depot, Langub, Davao City, Davao del Sur"),
    ("Project Stage", "Analysis and Proposed System"),
    ("Date", "December 11, 2026"),
    ("Class &amp; Section", "CC105 / BSIT-2E"),
    ("Group Name", "CC IM"),
    ("Group Members", "Tindoy, Rhammzthienne 59848221; Lim, Jasper 59842182 (Leader); Pamin, Paul Jericho; "
                      "Sagabaen, Ayman 59824968; Escobar, Kurt Roy P. 59841176"),
    ("Date of Submission", "December 11, 2026"),
]
ct = Table([[P("<b>%s:</b>" % k, cover_row), P(v, cover_row)] for k, v in cover], colWidths=[45 * mm, W - 45 * mm])
ct.setStyle(TableStyle([("VALIGN", (0, 0), (-1, -1), "TOP"), ("BOTTOMPADDING", (0, 0), (-1, -1), 4)]))
story += [ct, PageBreak()]

# ---------------- Contents ----------------
toc = TableOfContents()
toc.levelStyles = [
    ParagraphStyle("t0", fontName="Sans-Bold", fontSize=11, leading=18, textColor=INK, leftIndent=0),
    ParagraphStyle("t1", fontName="Sans", fontSize=10.5, leading=16, textColor=INK, leftIndent=16),
]
toc.dotsMinLevel = 0
story += [P("Table of Contents", ParagraphStyle("tc", parent=h1, alignment=TA_CENTER)), Spacer(1, 6), toc, PageBreak()]

# ---------------- I. Requirements ----------------
story.append(P("I. Requirements Specification", h1))
story.append(P("1.1 Introduction", h2))
story.append(P(
    "San-San Gas Depot is a small LPG depot in Langub, Davao City. It sells cooking gas to the families, "
    "carinderias, bakeshops and sari-sari stores around it. The depot carries three brands, Petron Gasul, "
    "Prycegas and Powerkalan, in 11 kg, 7 kg and 2.7 kg cylinders. It also sells 2.7 kg tanks that come "
    "with a burner, which are popular with small food stalls. The counter is open every day from 7:00 am to 7:00 pm."))
story.append(P(
    "Most buyers are regulars. A household comes back every few weeks when the tank runs out, and a carinderia "
    "may come back every few days. Before they make the trip, many of them call or message the depot with the "
    "same two questions: is it open, and is my size in stock? Answering those questions, writing down every "
    "sale and deciding when to order from suppliers are all done by hand right now."))
story.append(P(
    "This document explains the problems that come from running the depot that way, and it describes the "
    "website we built to solve them. The website has two sides. Customers can see the products, today's "
    "prices and whether the depot is open. The owner, as the admin, can record sales, keep track of stock "
    "and see how the business is doing."))

story.append(P("1.2 Current System Overview", h2))
story.append(P(
    "Today the depot runs on a logbook, a calculator, a printed price list and the owner's memory. It works "
    "while the depot is small and the owner is always at the counter, but it causes the same problems every week:"))
story.append(bullets([
    "<b>Stock is counted by looking.</b> Nobody knows exactly how many full 11 kg tanks are left until someone "
    "walks to the storage area and counts. The logbook and the actual pile often disagree.",
    "<b>Customers have to call for everything.</b> Opening hours, prices and stock are not posted anywhere online, "
    "so every question becomes a phone call or chat that the owner has to stop and answer, often while serving "
    "someone else.",
    "<b>Prices change and the paper does not keep up.</b> LPG prices move often. Each time, the price list is "
    "rewritten by hand, and a sale can still be charged at the old price.",
    "<b>Closing the day takes too long.</b> At 7:00 pm someone adds up the logbook line by line and compares it "
    "with the cash in the drawer and the GCash received. When the numbers do not match, there is no easy way to "
    "find the sale that caused it.",
    "<b>Reordering is a guess.</b> The owner calls a supplier when the pile looks small. Sometimes the call comes "
    "too late and a regular customer is turned away.",
    "<b>Changes leave no trace.</b> If a sale is crossed out or a number in the logbook is changed, there is no "
    "record of who did it or why.",
]))
story.append(P(
    "None of this is unusual for a small depot. The problem is that everything depends on one person being "
    "there and remembering everything, and that gets harder as the number of regular customers grows.",
    body))

story.append(P("1.3 Identified Risks", h2))
story.append(P("Staying with the manual process exposes the depot to these risks:", body_flat))
story.append(P("Operational", h3))
story.append(bullets([
    "Running out of a fast-selling size, usually the 11 kg refill, without noticing until a customer asks for it.",
    "Losing months of sales history if the logbook gets wet, torn or misplaced.",
    "Slow answers to customers who message the depot, which pushes them to buy from another dealer.",
]))
story.append(P("Financial", h3))
story.append(bullets([
    "Charging the wrong price after a price change.",
    "Cash and GCash totals that do not match the logbook, with no way to trace the mismatch.",
    "Stock that goes missing through leaks, damage or theft, with no record of when it happened.",
]))
story.append(P("Customer safety", h3))
story.append(bullets([
    "Many customers do not know what to do when they smell gas at home. The depot has no easy place to share "
    "safety steps besides telling people at the counter.",
]))

story.append(P("1.4 User Requirements", h2))
story.append(P("Based on the problems and risks above, the new system has to meet the following requirements.", body_flat))
story.append(P("1.4 A. Functional Requirements", h3))
story.append(numbered([
    "<b>Public product page.</b> The system shall show every LPG product with its photo, size, type, today's "
    "price and stock status (in stock, only a few left, or out of stock) to anyone who visits the website.",
    "<b>Open or closed status.</b> The system shall show whether the depot is open right now, using the current "
    "Philippine time, together with the weekly hours and the address.",
    "<b>Customer accounts.</b> A customer shall be able to sign up and sign in to see their own orders, receipts "
    "and monthly spending, and nothing that belongs to other customers.",
    "<b>Point of sale.</b> The admin shall be able to record a sale by choosing the product, quantity, customer, "
    "discount and payment method (Cash or GCash). The system shall compute the total and the change, and refuse "
    "the sale if there is not enough stock or not enough payment.",
    "<b>Automatic stock updates.</b> Stock shall go down when a sale is saved, go up when a supplier delivery is "
    "received, and come back when a sale is voided. Every one of these changes shall be recorded.",
    "<b>Receipts.</b> The system shall create a printable receipt with an invoice number for every sale.",
    "<b>Voiding a sale.</b> The admin shall be able to void a wrong sale. The system shall return the stock and "
    "record who voided it.",
    "<b>Low-stock alerts.</b> The system shall alert the admin when a product reaches its reorder level and list "
    "what needs to be restocked.",
    "<b>Reports.</b> The system shall provide a daily sales report, a sales graph, a sales ledger that can be "
    "downloaded as a spreadsheet file, and a dashboard with the day's figures.",
    "<b>Records.</b> The admin shall be able to keep lists of customers, suppliers and products. Removing a "
    "customer or product shall hide it without erasing past sales.",
    "<b>Account management.</b> The admin shall be able to add, edit, activate and deactivate accounts with three "
    "roles: Admin, Staff and Member.",
    "<b>Activity and audit logs.</b> The system shall record sign-ins, sales, voids, restocks, price changes and "
    "account changes, with the date and the person who did it.",
]))
story.append(P("1.4 B. Non-functional Requirements", h3))
story.append(bullets([
    "<b>Performance:</b> pages should open within a few seconds on an ordinary counter PC, so a sale can be "
    "recorded while the customer waits.",
    "<b>Reliability:</b> a sale, restock or void must either save completely or not at all. A half-saved sale "
    "must never change the stock.",
    "<b>Usability:</b> plain words, large buttons and a layout that works on a phone, so customers and the owner "
    "can use it without training.",
    "<b>Security:</b> passwords stored in encrypted form, a separate login for every user, and pages that check "
    "the user's role before showing anything. Customers can only see their own records.",
    "<b>Maintainability:</b> prices, photos, stock levels and opening hours can be changed by the admin without "
    "touching the code.",
]))
story.append(PageBreak())

# ---------------- II. Proposed system ----------------
story.append(P("II. Proposed System", h1))
story.append(P("2.1 System Overview of the Proposed System", h2))
story.append(P(
    "The proposed system is a website for San-San Gas Depot. It replaces the logbook and the printed price list "
    "with one database that both customers and the owner read from. What the customer sees on the website and "
    "what the owner records at the counter come from the same data, so they always agree."))
story.append(P(
    "The website has three parts. The <b>public page</b> is open to everyone and shows the products, today's "
    "prices, the open or closed status, gas safety steps, common questions and contact details. The <b>member "
    "area</b> is for customers who sign up and want to see their own orders and receipts. The <b>admin area</b> "
    "is where the owner records sales, receives deliveries, watches stock and reads reports."))
story += table(
    ["Current problem", "What happens now", "How the website solves it"],
    [
        ["Customers cannot check prices or stock", "They call or message, and wait for an answer",
         "The public page shows every product with its price, photo and stock status"],
        ["Customers do not know if the depot is open", "They call first or make the trip and find it closed",
         "A large banner shows Open now or Closed now with the current Philippine time"],
        ["Stock is counted by looking", "The logbook and the storage area disagree",
         "Stock changes automatically with every sale, restock and void"],
        ["Late reordering", "A size runs out before the supplier is called",
         "A bell and a sidebar count alert the admin when a product reaches its reorder level"],
        ["Slow end-of-day count", "The logbook is added up by hand at closing",
         "The daily report and dashboard show the day's total, number of sales and payment methods"],
        ["Wrong prices", "Old prices stay on paper after a price change",
         "The admin changes the price once and it updates the website and the point of sale together"],
        ["No trace of changes", "Crossed-out entries have no name or reason",
         "Every sale, void, restock, price change and account change is recorded in the activity and audit logs"],
        ["Lost records", "A damaged logbook means lost history",
         "All records are kept in the database and can be backed up"],
    ],
    [W * 0.27, W * 0.31, W * 0.42],
    title="Table 1. Problems the depot faces and how the website addresses them")

story.append(P("2.1 A. Who Uses the System", h2))
story.append(P(
    "Each person signs in with their own username and password, and the system shows them only what their "
    "role allows. Visitors who are not signed in can still see the public page."))
story += table(
    ["Role", "What they can do", "What they cannot do"],
    [
        ["Visitor (not signed in)", "See products, today's prices, stock status, open or closed status, hours, "
         "address, gas safety steps, questions and contact details. Sign up for an account.",
         "See any sales, customers, stock movements or reports."],
        ["Member (customer)", "Everything a visitor can do, plus see their own orders, receipts, monthly spending "
         "and account activity.", "Record sales, see other customers' orders, or open any admin page."],
        ["Staff", "View the sales ledger, the sales graph, the low-stock report, product stock and their own "
         "activity. Receive low-stock alerts.", "Record or void sales, receive deliveries, or manage accounts."],
        ["Admin (owner)", "Record and void sales, receive supplier deliveries, add and edit products and prices, "
         "manage customers, suppliers and accounts, read every report, the activity log and the audit log.",
         "Type over a product's stock count directly. Stock only changes through sales, deliveries and voids, so "
         "every change is recorded."],
    ],
    [W * 0.2, W * 0.45, W * 0.35],
    title="Table 2. Users of the system and what each role can do")

story.append(P("2.1 B. System Architecture", h2))
story.append(bullets([
    "<b>Hardware:</b> one desktop or laptop at the counter runs the website and the database. A printer is "
    "optional, for printing receipts. Customers use their own phones or computers.",
    "<b>Software:</b> the website is written in PHP and runs on the Apache web server. The data is kept in a "
    "MySQL (MariaDB) database. XAMPP installs all three on one Windows computer. The pages use Bootstrap for "
    "layout and Chart.js for the sales graphs.",
    "<b>Database logic:</b> the important rules live in the database itself, not only in the website. Stored "
    "procedures, transactions, triggers and functions make sure a sale, restock or void is saved completely or "
    "not at all, and that stock can never go below zero.",
]))
story += table(
    ["Database object", "Type", "What it does"],
    [
        ["txn_process_sale", "Transaction", "Saves a sale and its item together, or rolls everything back if stock or payment is not enough"],
        ["txn_restock_product", "Transaction", "Saves a supplier delivery, adds the stock and records the cost"],
        ["txn_void_sale", "Transaction", "Marks a sale as voided, returns the stock and writes an audit entry"],
        ["sp_process_sale", "Stored procedure", "Checks the quantity and payment method before passing the sale to the transaction"],
        ["sp_generate_daily_sales_report", "Stored procedure", "Lists one day's sales with the total, count and average"],
        ["sp_low_stock_report", "Stored procedure", "Lists products at or below their reorder level with a suggested order quantity"],
        ["trg_sale_items_before_insert", "Trigger", "Blocks a sale line when stock is short and computes the line total"],
        ["trg_sale_items_after_insert", "Trigger", "Deducts the stock and records the stock movement"],
        ["trg_products_before_update", "Trigger", "Stops stock from going negative and records every price change"],
        ["fn_compute_line_total", "Function", "Quantity times unit price"],
        ["fn_get_daily_total", "Function", "Total of completed sales for a given day"],
        ["fn_is_low_stock", "Function", "Tells whether a product is at or below its reorder level"],
    ],
    [W * 0.33, W * 0.2, W * 0.47],
    title="Table 3. Transactions, stored procedures, triggers and functions")

story.append(P("2.1 C. Products in the System", h2))
story.append(P(
    "The depot sells LPG only, so the product list is short. Prices are set by the admin and shown on the website "
    "the moment they are saved, so they are not fixed in this document."))
story += table(
    ["Product", "Brand", "Size", "Type"],
    [
        ["Petron Gasul 11 kg", "Petron Gasul", "11 kg", "Refill"],
        ["Prycegas 11 kg", "Prycegas", "11 kg", "Refill"],
        ["Petron Gasul 7 kg", "Petron Gasul", "7 kg", "Refill"],
        ["Powerkalan 2.7 kg", "Powerkalan", "2.7 kg", "Refill"],
        ["Petron Gasul 2.7 kg with burner", "Petron Gasul", "2.7 kg", "New tank with burner"],
        ["Powerkalan 2.7 kg with burner", "Powerkalan", "2.7 kg", "New tank with burner"],
    ],
    [W * 0.4, W * 0.22, W * 0.14, W * 0.24],
    title="Table 4. LPG products sold at San-San Gas Depot")

story.append(P("2.2 Benefits of the Proposed System", h2))
story.append(bullets([
    "<b>Fewer calls and messages.</b> Customers can check the price, the stock and whether the depot is open on "
    "their phone before they leave the house.",
    "<b>Accurate stock.</b> The count updates with every sale, delivery and void, so the number on the screen "
    "matches the storage area.",
    "<b>No surprise stockouts.</b> The admin is alerted before a size runs out, while there is still time to call "
    "the supplier.",
    "<b>Faster closing.</b> The day's total, number of sales and the split between cash and GCash are ready at "
    "closing time.",
    "<b>Clear records.</b> Every sale has a receipt and an invoice number, and every change has a name and a date "
    "beside it.",
    "<b>Safer customers.</b> The website explains what to do when you smell gas, in four short steps.",
]))

story.append(P("2.3 Capabilities and Limitations", h2))
story.append(P("2.3 A. Capabilities", h3))
story.append(bullets([
    "Shows products, prices, stock status and the open or closed status to the public, on phones and computers.",
    "Records sales with automatic totals, change and receipts, and refuses sales with too little stock or payment.",
    "Keeps stock correct through sales, deliveries and voids, and records every movement.",
    "Alerts the admin about low stock and produces daily reports, graphs and a downloadable sales ledger.",
    "Separates what visitors, members, staff and the admin can see and do.",
]))
story.append(CondPageBreak(45 * mm))
story.append(P("2.3 B. Limitations", h3))
story.append(bullets([
    "Customers cannot order or pay online yet. Members can see their orders and receipts, but purchases are still "
    "made at the counter.",
    "Each sale covers one product. A customer buying two different products gets two receipts.",
    "Payments are Cash and GCash only. There is no credit or \u201cutang\u201d tracking.",
    "The website runs on the counter PC. For customers to reach it from home, it has to be put on a web host or "
    "the depot's network has to be opened to the internet.",
    "Low-stock alerts appear inside the website only. There are no SMS or email notifications.",
    "Backups are not automatic. The database has to be exported regularly by the owner.",
]))

story.append(P("2.4 Hardware and Software Specifications", h2))
story += table(
    ["Item", "Minimum", "Recommended"],
    [
        ["Counter computer", "Intel Core i3 or equivalent, 4 GB RAM, 128 GB storage", "Intel Core i5, 8 GB RAM, 256 GB SSD"],
        ["Operating system", "Windows 10", "Windows 10 or 11"],
        ["Web server and database", "XAMPP with Apache, PHP 8 and MariaDB 10.4", "Same, kept updated"],
        ["Browser", "Any current browser (Chrome, Edge, Firefox)", "Google Chrome or Microsoft Edge"],
        ["Printer (optional)", "Any printer for receipts", "58 mm or 80 mm thermal receipt printer"],
        ["Internet", "Not needed for use at the counter", "Needed only if customers will open the website from home"],
    ],
    [W * 0.26, W * 0.37, W * 0.37],
    title="Table 5. Hardware and software specifications")
story.append(P("2.4 A. User Specifications", h3))
story.append(bullets([
    "Users should know how to use a mouse, a keyboard and a web browser.",
    "The admin should be shown how to record a sale, void a sale, receive a delivery and change a price.",
    "Customers only need a phone or computer with a browser. Signing up takes a name, a username and a password.",
]))


# ---------------- 2.5 Conceptual data model ----------------
story.append(PageBreak())
story.append(P("2.5 Conceptual Data Model", h2))
story.append(P(
    "The conceptual data model shows what the system keeps track of and how those things connect, before any "
    "code is written. Each box in the diagram is an entity, which becomes one table in the database. The lines "
    "show how the entities relate, and the symbols at each end say how many records can be on that side."))
story.append(P(
    "The sale sits in the middle of the model. A member of staff records it, a customer may be attached to it, "
    "and it holds one or more sale items, each pointing to a product. Deliveries work the same way from the other "
    "direction: a supplier delivers a restock, and its items add stock to products. Every change to a product's "
    "stock is written to the stock movements, so the count on the screen can always be explained."))
story += table(
    ["Entity", "What it stores"],
    [
        ["USER", "Everyone who can sign in: the admin (owner), staff and members, with their role and whether the account is active"],
        ["CUSTOMER", "People and businesses who buy gas. A customer can be linked to one member account so they can see their own orders"],
        ["SUPPLIER", "Companies the depot buys LPG from, with a contact person and phone number"],
        ["PRODUCT", "The six LPG items, with size, price, cost, current stock and the reorder level that triggers a low-stock alert"],
        ["SALE", "One purchase at the counter: invoice number, date, total, discount, payment method (Cash or GCash) and status"],
        ["SALE_ITEM", "The product and quantity inside a sale, with the price at the time of the sale"],
        ["RESTOCK", "One delivery received from a supplier, with the date and total cost"],
        ["RESTOCK_ITEM", "The product, quantity and unit cost inside a delivery"],
        ["STOCK_MOVEMENT", "Every change to a product's stock: sale, restock, void return or opening stock"],
        ["ACTIVITY_LOG", "What each user did and when: sign-ins, sales, voids, restocks and account changes"],
        ["AUDIT_LOG", "Old and new values whenever a price or a sale's status changes, and who changed it"],
    ],
    [W * 0.24, W * 0.76],
    title="Table 6. Entities in the San-San Gas Depot database")
story += table(
    ["Relationship", "Cardinality", "What it means"],
    [
        ["USER records SALE", "One to zero or more", "Every sale is recorded by one user. A user may have recorded no sales yet."],
        ["CUSTOMER buys SALE", "Zero or one to zero or more", "A sale may name one customer, or none for a walk-in buyer."],
        ["USER has CUSTOMER (member account)", "Zero or one to zero or one", "A member account is linked to at most one customer record, so members see only their own orders."],
        ["SALE contains SALE_ITEM", "One to one or more", "A sale always has at least one item."],
        ["PRODUCT sold as SALE_ITEM", "One to zero or more", "Each sale item is one product. A product may not have been sold yet."],
        ["SUPPLIER delivers RESTOCK", "One to zero or more", "Each delivery comes from one supplier."],
        ["USER receives RESTOCK", "One to zero or more", "Each delivery is received by one user."],
        ["RESTOCK contains RESTOCK_ITEM", "One to one or more", "A delivery always has at least one item."],
        ["RESTOCK_ITEM adds stock to PRODUCT", "Zero or more to one", "Each delivery item adds stock to one product."],
        ["PRODUCT has STOCK_MOVEMENT", "One to zero or more", "Every stock change belongs to one product."],
        ["USER logs STOCK_MOVEMENT", "Zero or one to zero or more", "A stock change records who caused it, when known."],
        ["USER performs ACTIVITY_LOG", "Zero or one to zero or more", "Each activity entry names the user who did it."],
        ["USER changes AUDIT_LOG", "Zero or one to zero or more", "Each audit entry names the user who made the change."],
    ],
    [W * 0.34, W * 0.24, W * 0.42],
    title="Table 7. Relationships between the entities")
story.append(NextPageTemplate("land"))
story.append(PageBreak())
story.append(Paragraph("Figure 1. Conceptual data model (ERD) of the San-San Gas Depot Sales and Inventory System", caption))
story.append(ERDFlowable())

doc = Doc(OUT, pagesize=A4, leftMargin=25 * mm, rightMargin=25 * mm, topMargin=22 * mm, bottomMargin=24 * mm,
          title="San-San Gas Depot Sales and Inventory System", author="CC IM, CC105 / BSIT-2E",
          subject="Requirements Specification and Proposed System")
doc.multiBuild(story)
print("written", OUT)
