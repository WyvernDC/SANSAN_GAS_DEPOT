"""Conceptual ERD for San-San Gas Depot, drawn with crow's-foot notation from database/schema.sql."""
import math
from reportlab.lib import colors
from reportlab.platypus import Flowable

INK = colors.HexColor("#2B1709")
FLAME = colors.HexColor("#C9520D")
TINT = colors.HexColor("#FFF1E6")
LINE = colors.HexColor("#E4CDBB")
MUTED = colors.HexColor("#7C5B45")

W, H = 790, 522           # diagram space; y grows downward in the layout below
BOX_W, HEAD, ROW = 150, 19, 12.5
COL_X = [10, 213, 416, 619]
ROW_TOP = [20, 176, 344]

# name: (col, row, [(tag, attribute)])
ENTITIES = {
    "ACTIVITY_LOG":   (0, 0, [("PK", "log_id"), ("FK", "user_id"), ("", "action"), ("", "details"), ("", "created_at")]),
    "SUPPLIER":       (1, 0, [("PK", "supplier_id"), ("", "supplier_name"), ("", "contact_person"), ("", "phone")]),
    "RESTOCK":        (2, 0, [("PK", "restock_id"), ("FK", "supplier_id"), ("FK", "user_id"), ("", "restock_date"), ("", "total_cost")]),
    "RESTOCK_ITEM":   (3, 0, [("PK", "restock_item_id"), ("FK", "restock_id"), ("FK", "product_id"), ("", "qty"), ("", "unit_cost")]),
    "AUDIT_LOG":      (0, 1, [("PK", "log_id"), ("FK", "changed_by"), ("", "table_name"), ("", "field_name"), ("", "old_value"), ("", "new_value")]),
    "USER":           (1, 1, [("PK", "user_id"), ("", "username"), ("", "full_name"), ("", "role"), ("", "is_active")]),
    "STOCK_MOVEMENT": (2, 1, [("PK", "movement_id"), ("FK", "product_id"), ("FK", "user_id"), ("", "movement_type"), ("", "qty"), ("", "movement_date")]),
    "PRODUCT":        (3, 1, [("PK", "product_id"), ("", "product_name"), ("", "size_kg"), ("", "unit_price"), ("", "stock_qty"), ("", "reorder_level")]),
    "CUSTOMER":       (0, 2, [("PK", "customer_id"), ("FK", "user_id"), ("", "full_name"), ("", "phone"), ("", "customer_type")]),
    "SALE":           (1, 2, [("PK", "sale_id"), ("FK", "customer_id"), ("FK", "user_id"), ("", "invoice_no"), ("", "sale_date"),
                              ("", "total_amount"), ("", "payment_method"), ("", "status")]),
    "SALE_ITEM":      (2, 2, [("PK", "sale_item_id"), ("FK", "sale_id"), ("FK", "product_id"), ("", "qty"), ("", "unit_price"), ("", "line_total")]),
}


def box(name):
    c, r, attrs = ENTITIES[name]
    x, y = COL_X[c], ROW_TOP[r]
    return x, y, BOX_W, HEAD + len(attrs) * ROW + 6


def L(n): return box(n)[0]
def R(n): return box(n)[0] + BOX_W
def T(n): return box(n)[1]
def B(n): x, y, w, h = box(n); return y + h


HY = 44  # height of horizontal links below a row's top edge

# (points, start symbol, end symbol, label, label position index, label offset)
# symbols: one, zero_one, many, zero_many
LINKS = [
    ([(R("SUPPLIER"), T("SUPPLIER") + HY), (L("RESTOCK"), T("RESTOCK") + HY)], "one", "zero_many", "delivers"),
    ([(R("RESTOCK"), T("RESTOCK") + HY), (L("RESTOCK_ITEM"), T("RESTOCK_ITEM") + HY)], "one", "many", "contains"),
    ([(L("RESTOCK_ITEM") + 75, B("RESTOCK_ITEM")), (L("PRODUCT") + 75, T("PRODUCT"))], "zero_many", "one", "adds stock to"),
    ([(L("USER") + 112, T("USER")), (L("USER") + 112, T("USER") - 30), (L("RESTOCK") + 40, T("USER") - 30),
      (L("RESTOCK") + 40, B("RESTOCK"))], "one", "zero_many", "receives"),
    ([(L("ACTIVITY_LOG") + 75, B("ACTIVITY_LOG")), (L("ACTIVITY_LOG") + 75, T("USER") - 30), (L("USER") + 38, T("USER") - 30),
      (L("USER") + 38, T("USER"))], "zero_many", "zero_one", "performed by"),
    ([(L("USER"), T("USER") + HY), (R("AUDIT_LOG"), T("AUDIT_LOG") + HY)], "zero_one", "zero_many", "changes"),
    ([(R("USER"), T("USER") + HY), (L("STOCK_MOVEMENT"), T("STOCK_MOVEMENT") + HY)], "zero_one", "zero_many", "logs"),
    ([(L("PRODUCT"), T("PRODUCT") + HY), (R("STOCK_MOVEMENT"), T("STOCK_MOVEMENT") + HY)], "one", "zero_many", "has"),
    ([(L("USER") + 112, B("USER")), (L("SALE") + 112, T("SALE"))], "one", "zero_many", "records"),
    ([(L("USER") + 38, B("USER")), (L("USER") + 38, T("SALE") - 28), (L("CUSTOMER") + 75, T("SALE") - 28),
      (L("CUSTOMER") + 75, T("CUSTOMER"))], "zero_one", "zero_one", "member account"),
    ([(R("CUSTOMER"), T("CUSTOMER") + HY), (L("SALE"), T("SALE") + HY)], "zero_one", "zero_many", "buys"),
    ([(R("SALE"), T("SALE") + HY), (L("SALE_ITEM"), T("SALE_ITEM") + HY)], "one", "many", "contains"),
    ([(R("SALE_ITEM"), T("SALE_ITEM") + HY), (L("PRODUCT") + 75, T("SALE_ITEM") + HY), (L("PRODUCT") + 75, B("PRODUCT"))],
     "zero_many", "one", "sold as"),
]


def draw(c, legend=True):
    """Draws the diagram with its top-left corner at the current origin, in a W x H area."""
    Y = lambda y: H - y

    def symbol(p, q, kind):
        # p is where the line meets the entity; q is the next point along the line.
        dx, dy = q[0] - p[0], q[1] - p[1]
        n = math.hypot(dx, dy); ux, uy = dx / n, dy / n; px, py = -uy, ux
        at = lambda d, s=0: (p[0] + ux * d + px * s, p[1] + uy * d + py * s)

        def bar(d):
            a, b = at(d, 5.5), at(d, -5.5); c.line(a[0], Y(a[1]), b[0], Y(b[1]))

        def ring(d):
            m = at(d); c.setFillColor(colors.white); c.circle(m[0], Y(m[1]), 3.4, stroke=1, fill=1)

        def crow():
            m = at(11)
            for s in (-6, 0, 6):
                e = at(0, s); c.line(m[0], Y(m[1]), e[0], Y(e[1]))

        if kind == "one": bar(5); bar(10)
        elif kind == "zero_one": bar(5); ring(14)
        elif kind == "many": crow(); bar(14)
        elif kind == "zero_many": crow(); ring(18)

    # Links first, so entity boxes sit on top of any line ends.
    c.setStrokeColor(INK); c.setLineWidth(0.9)
    for pts, s_kind, e_kind, label in LINKS:
        path = c.beginPath(); path.moveTo(pts[0][0], Y(pts[0][1]))
        for x, y in pts[1:]: path.lineTo(x, Y(y))
        c.drawPath(path, stroke=1, fill=0)
        symbol(pts[0], pts[1], s_kind); symbol(pts[-1], pts[-2], e_kind)
        # Label: on the longest segment, beside its middle.
        segs = list(zip(pts, pts[1:]))
        a, b = max(segs, key=lambda s: math.hypot(s[1][0] - s[0][0], s[1][1] - s[0][1]))
        mx, my = (a[0] + b[0]) / 2, (a[1] + b[1]) / 2
        c.setFont("Sans", 7.2); c.setFillColor(MUTED)
        if abs(a[1] - b[1]) < 0.1:      # horizontal: above the line
            c.drawCentredString(mx, Y(my - 9), label)
        else:                            # vertical: to the right of the line
            c.drawString(mx + 5, Y(my + 2.5), label)

    for name, (col, row, attrs) in ENTITIES.items():
        x, y, w, h = box(name)
        c.setFillColor(colors.white); c.setStrokeColor(FLAME); c.setLineWidth(1)
        c.rect(x, Y(y + h), w, h, stroke=1, fill=1)
        c.setFillColor(FLAME); c.rect(x, Y(y + HEAD), w, HEAD, stroke=0, fill=1)
        c.setFillColor(colors.white); c.setFont("Sans-Bold", 9)
        c.drawCentredString(x + w / 2, Y(y + 13), name)
        for i, (tag, attr) in enumerate(attrs):
            ty = y + HEAD + 11 + i * ROW
            if tag:
                c.setFont("Sans-Bold", 6.8); c.setFillColor(FLAME); c.drawString(x + 6, Y(ty), tag)
            c.setFont("Sans-Bold" if tag == "PK" else "Sans", 8.2); c.setFillColor(INK)
            c.drawString(x + 24, Y(ty), attr)

    if legend:
        lx, ly = 10, 500
        c.setFont("Sans-Bold", 8); c.setFillColor(INK); c.drawString(lx, Y(ly), "How to read the lines:")
        items = [("one", "exactly one"), ("zero_one", "zero or one"), ("many", "one or more"), ("zero_many", "zero or more")]
        x = lx + 105
        for kind, text in items:
            c.setStrokeColor(INK); c.setLineWidth(0.9)
            c.line(x, Y(ly - 3), x + 34, Y(ly - 3))
            symbol((x, ly - 3), (x + 34, ly - 3), kind)
            c.setFont("Sans", 8); c.setFillColor(INK); c.drawString(x + 40, Y(ly), text)
            x += 125
        c.setFillColor(MUTED); c.setFont("Sans", 7.6)
        c.drawString(lx, Y(ly + 17), "PK = primary key, FK = foreign key. The symbol next to an entity says how many of that entity "
                                     "take part in the relationship.")


class ERDFlowable(Flowable):
    def wrap(self, aw, ah):
        self.s = min(1.0, aw / W, ah / H)
        return W * self.s, H * self.s

    def draw(self):
        self.canv.saveState(); self.canv.scale(self.s, self.s); draw(self.canv); self.canv.restoreState()


if __name__ == "__main__":
    import sys
    from reportlab.pdfgen import canvas
    from reportlab.lib.pagesizes import A4, landscape
    import make_pdf_fonts  # noqa: F401  registers Sans fonts
    out = sys.argv[1]
    pw, ph = landscape(A4)
    cv = canvas.Canvas(out, pagesize=(pw, ph))
    cv.setTitle("San-San Gas Depot - Conceptual Data Model (ERD)")
    cv.setFont("Sans-Bold", 15); cv.setFillColor(INK)
    cv.drawString(26, ph - 34, "San-San Gas Depot: Conceptual Data Model (ERD)")
    s = min((pw - 52) / W, (ph - 60) / H)
    cv.saveState(); cv.translate(26, ph - 50 - H * s); cv.scale(s, s); draw(cv); cv.restoreState()
    cv.showPage(); cv.save()
    print("written", out)
