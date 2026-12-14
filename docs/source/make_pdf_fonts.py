from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
F = "C:/Windows/Fonts/"
pdfmetrics.registerFont(TTFont("Sans", F + "arial.ttf"))
pdfmetrics.registerFont(TTFont("Sans-Bold", F + "arialbd.ttf"))
