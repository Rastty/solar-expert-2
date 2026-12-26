"""Read-only Shoptet product-detail evidence. Never qualify catalog writes."""
import json
import re
import sys
from decimal import Decimal
from html.parser import HTMLParser

VOID = set("area base br col embed hr img input link meta param source track wbr".split())
SKIP = {"script", "style", "template", "noscript"}
class Node:
    def __init__(self, tag, attrs=()):
        self.tag, self.attrs, self.parts = tag, dict(attrs), []
    def walk(self):
        yield self
        for child in self.parts:
            if isinstance(child, Node):
                yield from child.walk()
    def text(self):
        if self.tag in SKIP or "hidden" in self.attrs or self.attrs.get("aria-hidden") == "true":
            return ""
        return " ".join(" ".join(x.text() if isinstance(x, Node) else x for x in self.parts).split())
    def cls(self, name):
        return name in self.attrs.get("class", "").split()
class Tree(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.root = Node("root")
        self.stack = [self.root]
        self.count = 0
    def handle_starttag(self, tag, attrs):
        self.count += 1
        if self.count > 40000 or len(self.stack) > 160:
            raise ValueError("html_complexity_limit")
        node = Node(tag, attrs)
        self.stack[-1].parts.append(node)
        if tag not in VOID:
            self.stack.append(node)
    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        if tag not in VOID:
            self.handle_endtag(tag)
    def handle_endtag(self, tag):
        for i in range(len(self.stack)-1, 0, -1):
            if self.stack[i].tag == tag:
                del self.stack[i:]
                return
    def handle_data(self, data):
        self.stack[-1].parts.append(data)

def amount(text, net=False):
    pattern = r"(\d{1,3}(?: \d{3})+|\d{1,6})(?:,(\d{2}))? Kč" + (r" bez DPH" if net else "")
    match = re.fullmatch(pattern, text, re.I)
    if not match:
        return None
    value = Decimal(match[1].replace(" ", "") + "." + (match[2] or "00"))
    return value if 0 < value < 250000 else None

def assess(html, url, sku, ean, mpn, model):
    tree = Tree()
    tree.feed(html)
    nodes = list(tree.root.walk())
    canon = [n.attrs.get("href") for n in nodes if n.tag == "link" and "canonical" in n.attrs.get("rel", "").split()]
    headings = [n.text() for n in nodes if n.tag == "h1"]
    roots = [n for n in nodes if n.cls("p-detail")]
    diag = {"canonical_exact": canon == [url], "h1_count": len(headings),
            "detail_count": len(roots), "inner_count": sum(n.cls("p-detail-inner") for n in nodes),
            "global_price_final_count": sum(n.cls("price-final") for n in nodes),
            "global_availability_label_count": sum(n.cls("availability-label") for n in nodes),
            "global_p_code_count": sum(n.cls("p-code") for n in nodes),
            "global_price_additional_count": sum(n.cls("price-additional") for n in nodes)}
    result = {"status": "scoped_detail_unproven", "diagnostics": diag}
    if not diag["canonical_exact"] or len(headings) != 1 or len(roots) != 1:
        return result
    heading = headings[0]
    if not re.fullmatch(r"Victron Energy Solární regulátor SmartSolar MPPT " + re.escape(model) + r", 12/24V, \d+A", heading, re.I):
        return result
    scope = list(roots[0].walk())
    inners = [n for n in scope if n.cls("p-detail-inner")]
    if len(inners)!=1:
        return result
    main = list(inners[0].walk())
    def texts(cls):
        return [n.text() for n in main if n.cls(cls) and n.text()]
    codes, gross, net, stocks = (texts(c) for c in ("p-code", "price-final", "price-additional", "availability-label"))
    rows = {}
    for n in scope:
        if n.tag != "tr":
            continue
        cells = [x.text() for x in n.walk() if x.tag in ("th", "td")]
        if len(cells) == 2:
            rows.setdefault(cells[0].rstrip(":").strip(), []).append(cells[1])
    # Count exact visible expected values in table rows; do not emit other page content.
    diag["ean_exact_row_text_count"] = sum(n.tag=="tr" and n.text() in ("EAN: "+ean,"EAN : "+ean,"EAN "+ean) for n in scope)
    diag["mpn_exact_row_text_count"] = sum(n.tag=="tr" and n.text() in ("Produktové číslo výrobce: "+mpn,"Produktové číslo výrobce : "+mpn,"Produktové číslo výrobce "+mpn) for n in scope)
    diag["parameter_table_count"] = sum(n.cls("detail-parameters") for n in scope)
    diag["code_exact_text_count"] = sum(x in (sku,"Kód: "+sku,"Kód "+sku,"Kód : "+sku) for x in codes)
    diag.update({"scoped_code_count":len(codes), "scoped_gross_count":len(gross),
                 "scoped_net_count":len(net), "scoped_stock_count":len(stocks),
                 "ean_row_exact":rows.get("EAN")==[ean],
                 "mpn_row_exact":rows.get("Produktové číslo výrobce")==[mpn],
                 "sku_exact":len(codes)==1 and codes[0] in (sku, "Kód: "+sku, "Kód "+sku, "Kód : "+sku)})
    if not all(diag[k] for k in ("ean_row_exact","mpn_row_exact","sku_exact")):
        return result
    if not (len(gross)==len(net)==len(stocks)==1):
        return result
    p, q = amount(gross[0]), amount(net[0], True)
    stock = re.fullmatch(r"Skladem(?: \(([1-9]\d*) ks\))?", stocks[0], re.I)
    diag["vat_reconciles"] = bool(p and q and abs(p-q*Decimal("1.21"))<=Decimal("0.02"))
    diag["explicit_in_stock"] = bool(stock)
    if not diag["vat_reconciles"] or not stock:
        return result
    return {"status":"scoped_detail_candidate", "price_czk":float(p), "availability":"in_stock",
            "diagnostics":diag}

def self_test():
    url="https://www.battery.cz/example/"
    html='<link rel="canonical" href="'+url+'"><h1>Victron Energy Solární regulátor SmartSolar MPPT 75/10, 12/24V, 10A</h1><div class="p-detail"><div class="p-detail-inner"><div class="p-code">Kód: E7354</div><strong class="price-final">1 652 Kč</strong><span class="price-additional">1 365,29 Kč bez DPH</span><span class="availability-label">Skladem (6 ks)</span><table><tr><th>EAN:</th><td>8719076040798</td></tr><tr><th>Produktové číslo výrobce:</th><td>SCC075010060R</td></tr></table></div><div class="price-final">999 Kč</div></div>'
    args=(url,"E7354","8719076040798","SCC075010060R","75/10")
    assert assess(html,*args)["price_czk"]==1652
    for bad in (html.replace("E7354","E73540"),html.replace("Skladem (6 ks)","Na dotaz"),
                html.replace("1 365,29","999,99"),html.replace("8719076040798","8719076040799"),
                html.replace('class="p-code"','class="other"'),
                html.replace("</table>","</table><span class='price-final'>2 Kč</span>")):
        assert assess(bad,*args)["status"]=="scoped_detail_unproven"

if __name__=="__main__":
    self_test()
    raw=sys.stdin.buffer.read(2000001)
    if len(raw)>2000000:
        raise ValueError("html_limit")
    print(json.dumps(assess(raw.decode("utf-8"),*sys.argv[1:]), ensure_ascii=False))
