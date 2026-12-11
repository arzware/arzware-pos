#!/usr/bin/env python3
"""Fill a development installation with a small café's data, through the real forms.

Signs in like a browser (CSRF token, session cookie) and posts the same fields
the product's forms send: a VAT rate, customers and a supplier (some with Arabic
names), items with opening stock, a purchase bill, back-office and POS sales and
a sale return. Used for screenshots, PDF checks and manual testing.

Never point it at production.

Usage: python3 tools/upgrade/demo-data.py http://127.0.0.1:8085 admin 12345678
"""
import re
import sys
from datetime import date

import requests

base, user, password = (sys.argv[1:4] + [None, None, None])[:3]
if not (base and user and password):
    sys.exit(__doc__)
base = base.rstrip("/")
s = requests.Session()
today = date.today().isoformat()


def token():
    html = s.get(f"{base}/login" if not s.cookies.get("laravel_session") else f"{base}/dashboard").text
    m = re.search(r'name="csrf-token" content="([^"]+)"', html) or re.search(r'name="_token" value="([^"]+)"', html)
    return m.group(1)


def post(path, data, method="POST"):
    data = dict(data)
    if method != "POST":
        data["_method"] = method
    r = s.post(f"{base}{path}", data=data, headers={"X-CSRF-TOKEN": token(), "Accept": "application/json", "X-Requested-With": "XMLHttpRequest"})
    if r.status_code != 200:
        sys.exit(f"{path} answered {r.status_code}: {r.text[:400]}")
    return r.json()


def lookup(path_list, key, value):
    """Find an id through a select2/ajax list endpoint the forms use."""
    r = s.get(f"{base}{path_list}", headers={"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"})
    for row in r.json().get("results", r.json().get("data", [])):
        if str(row.get(key, "")).strip() == value:
            return row["id"]
    return None


def rows(lines, payments, price_field, warehouse, unit, cash):
    d = {"row_count": len(lines), "row_count_payments": len(payments)}
    for i, l in enumerate(lines):
        d.update({f"item_id[{i}]": l["item"], f"warehouse_id[{i}]": warehouse, f"description[{i}]": "",
                  f"quantity[{i}]": l["qty"], f"unit_id[{i}]": unit, f"{price_field}[{i}]": l["price"], f"mrp[{i}]": 0,
                  f"discount[{i}]": l.get("discount", "0"), f"discount_type[{i}]": l.get("discount_type", "percentage"),
                  f"discount_amount[{i}]": l.get("discount_amount", "0"), f"tax_id[{i}]": l["tax"],
                  f"tax_type[{i}]": "exclusive", f"tax_amount[{i}]": l["tax_amount"], f"total[{i}]": l["total"]})
    for i, p in enumerate(payments):
        d.update({f"payment_amount[{i}]": p, f"payment_type_id[{i}]": cash, f"payment_note[{i}]": ""})
    return d


# Sign in
html = s.get(f"{base}/login").text
csrf = (re.search(r'name="csrf-token" content="([^"]+)"', html) or re.search(r'name="_token" value="([^"]+)"', html)).group(1)
r = s.post(f"{base}/login", data={"username": user, "password": password, "_token": csrf},
           headers={"Accept": "application/json", "X-Requested-With": "XMLHttpRequest", "X-CSRF-TOKEN": csrf})
if r.status_code != 200:
    sys.exit(f"sign-in failed: {r.status_code} {r.text[:200]}")

# Reference data the installation already has (looked up, never assumed)
ids = {}
page = s.get(f"{base}/item/create").text
ids["warehouse"] = re.search(r'<option value="(\d+)"[^>]*>\s*Main', page).group(1)
ids["unit"] = re.search(r'<option value="(\d+)"[^>]*>\s*Pieces', page).group(1)
ids["category"] = re.search(r'name="item_category_id"[\s\S]*?<option value="(\d+)"', page).group(1)
ajax = {"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}
ids["cash"] = next(p["id"] for p in s.get(f"{base}/payment-type/ajax/get-list", headers=ajax).json()["results"] if p["text"] == "Cash")
ids["currency"] = re.search(r'name="currency_id"[\s\S]*?<option value="(\d+)"', s.get(f"{base}/party/customer/create").text).group(1)

vat = post("/tax/store", {"name": "VAT 11%", "rate": "11", "status": 1})["data"]["id"]


def party(kind, first, last):
    post("/party/store", {"operation": "save", "party_type": kind, "first_name": first, "last_name": last, "status": 1,
                          "transaction_date": today, "opening_balance": 0, "is_set_credit_limit": 0, "currency_id": ids["currency"]})
    for p in s.get(f"{base}/party/ajax/get-list", params={"party_type": kind, "search": first},
                   headers={"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}).json().get("results", []):
        if first in p.get("text", ""):
            return p["id"]
    sys.exit(f"party {first} not found after saving")


def item(code, name, sale, purchase, qty):
    post("/item/store", {"operation": "save", "is_service": 0, "item_code": code, "name": name, "item_category_id": ids["category"],
                         "base_unit_id": ids["unit"], "secondary_unit_id": ids["unit"], "conversion_rate": 1, "status": 1,
                         "sale_price": sale, "is_sale_price_with_tax": 0, "sale_price_discount": 0, "sale_price_discount_type": "percentage",
                         "purchase_price": purchase, "is_purchase_price_with_tax": 0, "tax_id": vat, "is_wholesale_price_with_tax": 0,
                         "tracking_type": "regular", "warehouse_id": ids["warehouse"], "transaction_date": today,
                         "opening_quantity": qty, "stock_entry_price": purchase, "min_stock": 5, "mrp": 0,
                         # sent by the browser form even when empty (ItemRequest reads them unchecked)
                         "item_location": "", "hsn": "", "sku": "", "brand_id": "", "description": "", "msp": "",
                         "wholesale_price": "", "profit_margin": "", "serial_number_json": "", "batch_details_json": ""})
    for it in s.get(f"{base}/item/ajax/get-list", params={"search": code},
                    headers={"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}).json():
        if str(it.get("item_code")) == code:
            return it["id"]
    sys.exit(f"item {code} not found after saving")


supplier = party("supplier", "Bekaa", "Roasters")
walkin = party("customer", "Walk-in", "Customer")
office = party("customer", "Hamra", "Office")
arabic = party("customer", "مطعم", "بيروت")
beans = item("BEANS", "Coffee beans 1kg", "25.00", "15.00", "10")
milk = item("MILK", "Milk 1L", "2.00", "1.20", "40")
croissant = item("CROI", "Croissant", "2.50", "0.90", "24")
arabic_coffee = item("QAHWA", "قهوة عربية", "3.00", "1.00", "60")

L = lambda it, qty, price, tax_amount, total, **kw: dict(item=it, qty=qty, price=price, tax=vat, tax_amount=tax_amount, total=total, **kw)
common = (ids["warehouse"], ids["unit"], ids["cash"])

post("/purchase/bill/store", {"operation": "save", "party_id": supplier, "purchase_date": today, "prefix_code": "PB/", "count_id": 1,
                              "reference_no": "INV-2207", "round_off": "0", "grand_total": "337.44", "shipping_charge": "0",
                              **rows([L(beans, "20", "15.00", "29.70", "299.70", discount="10", discount_amount="30.00"),
                                      L(milk, "30", "1.20", "3.74", "37.74", discount="2", discount_type="fixed", discount_amount="2.00")],
                                     ["200.00", "100.50"], "purchase_price", *common)})
post("/sale/invoice/store", {"operation": "save", "party_id": office, "sale_date": today, "prefix_code": "SL/", "count_id": 1,
                             "reference_no": "PO-77", "round_off": "-0.39", "grand_total": "112.00",
                             **rows([L(beans, "3", "25.00", "7.84", "79.09", discount="5", discount_amount="3.75"),
                                     L(croissant, "12", "2.50", "3.30", "33.30")], ["50.00"], "sale_price", *common)})
post("/sale/invoice/store", {"operation": "save", "party_id": arabic, "sale_date": today, "prefix_code": "SL/", "count_id": 2,
                             "reference_no": "", "note": "طلبية أسبوعية", "round_off": "0", "grand_total": "39.96",
                             **rows([L(arabic_coffee, "12", "3.00", "3.96", "39.96")], ["39.96"], "sale_price", *common)})
post("/sale/invoice/store", {"operation": "save", "is_pos_form": "true", "invoice_status": "finished", "party_id": walkin,
                             "sale_date": today, "prefix_code": "SL/", "count_id": 3, "round_off": "0", "grand_total": "12.77",
                             **rows([L(milk, "2", "2.00", "0.44", "4.44"), L(croissant, "3", "2.50", "0.83", "8.33")],
                                    ["20.00", "0"], "sale_price", *common)})
post("/sale/return/store", {"operation": "save", "party_id": office, "return_date": today, "prefix_code": "SR/", "count_id": 1,
                            "reference_no": "SL/1", "note": "damaged bag", "round_off": "0", "grand_total": "26.36",
                            **rows([L(beans, "1", "25.00", "2.61", "26.36", discount="5", discount_amount="1.25")], ["26.36"], "sale_price", *common)})
print("demo data created: 4 customers/suppliers, 4 items, 1 purchase bill, 3 sales (1 POS), 1 sale return")
