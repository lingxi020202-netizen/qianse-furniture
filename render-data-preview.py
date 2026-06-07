from pathlib import Path

from PIL import Image, ImageDraw, ImageFont


out = Path("data-view-preview.png")
width, height = 1180, 920
image = Image.new("RGB", (width, height), "#f6f7f9")
draw = ImageDraw.Draw(image)

font_paths = [
    r"C:\Windows\Fonts\msyh.ttc",
    r"C:\Windows\Fonts\simhei.ttf",
    r"C:\Windows\Fonts\arial.ttf",
]
font_path = next((path for path in font_paths if Path(path).exists()), None)


def make_font(size, bold=False):
    if bold:
        bold_paths = [r"C:\Windows\Fonts\msyhbd.ttc", r"C:\Windows\Fonts\simhei.ttf"]
        bold_path = next((path for path in bold_paths if Path(path).exists()), font_path)
        return ImageFont.truetype(bold_path, size)
    return ImageFont.truetype(font_path, size) if font_path else ImageFont.load_default()


title_font = make_font(34, True)
h2_font = make_font(21, True)
body_font = make_font(16)
small_font = make_font(14)
number_font = make_font(30, True)
th_font = make_font(15, True)

left = 32
right = width - 32
card = "#ffffff"
border = "#e5e7eb"
muted = "#667085"
text = "#1f2328"
head_bg = "#fafafa"

draw.text((left, 32), "注册用户与订单展示", fill=text, font=title_font)
draw.text((left, 78), "千色家私 MySQL 数据前端页面", fill=muted, font=body_font)
draw.rounded_rectangle((right - 116, 42, right, 82), radius=6, outline="#1f2328", fill="#ffffff", width=1)
draw.text((right - 92, 51), "返回首页", fill=text, font=small_font)

summary_y = 120
gap = 12
card_width = (width - 64 - gap * 2) // 3
summary = [("注册用户", "3"), ("订单需求", "2"), ("数据库状态", "正常")]
for index, (label, value) in enumerate(summary):
    x = left + index * (card_width + gap)
    draw.rounded_rectangle((x, summary_y, x + card_width, summary_y + 92), radius=8, fill=card, outline=border)
    draw.text((x + 16, summary_y + 16), label, fill=muted, font=small_font)
    draw.text((x + 16, summary_y + 44), value, fill=text, font=number_font)

panel_x = left
panel_width = width - 64
users_y = 236
panel_height = 226
draw.rounded_rectangle((panel_x, users_y, panel_x + panel_width, users_y + panel_height), radius=8, fill=card, outline=border)
draw.line((panel_x, users_y + 58, panel_x + panel_width, users_y + 58), fill=border)
draw.text((panel_x + 18, users_y + 17), "用户注册表", fill=text, font=h2_font)
draw.text((panel_x + panel_width - 56, users_y + 20), "users", fill=muted, font=small_font)

columns = [60, 220, 420, 680]
headers = ["ID", "姓名", "手机号", "注册时间"]
row_y = users_y + 58
draw.rectangle((panel_x + 1, row_y + 1, panel_x + panel_width - 1, row_y + 42), fill=head_bg)
for x, header in zip(columns, headers):
    draw.text((panel_x + x, row_y + 13), header, fill=muted, font=th_font)

users = [
    ["3", "陈女士", "13800008888", "2026-06-05 21:48:12"],
    ["2", "李先生", "13900006666", "2026-06-05 20:16:32"],
    ["1", "王先生", "13700001234", "2026-06-05 19:02:08"],
]
for row_index, row in enumerate(users):
    y = row_y + 42 + row_index * 40
    draw.line((panel_x, y, panel_x + panel_width, y), fill=border)
    for x, cell in zip(columns, row):
        draw.text((panel_x + x, y + 11), cell, fill=text, font=body_font)

orders_y = 490
orders_height = 374
draw.rounded_rectangle((panel_x, orders_y, panel_x + panel_width, orders_y + orders_height), radius=8, fill=card, outline=border)
draw.line((panel_x, orders_y + 58, panel_x + panel_width, orders_y + 58), fill=border)
draw.text((panel_x + 18, orders_y + 17), "用户订单表", fill=text, font=h2_font)
draw.text((panel_x + panel_width - 62, orders_y + 20), "orders", fill=muted, font=small_font)

row_y = orders_y + 58
draw.rectangle((panel_x + 1, row_y + 1, panel_x + panel_width - 1, row_y + 42), fill=head_bg)
order_columns = [24, 78, 220, 326, 436, 560, 690, 810, 950]
order_headers = ["ID", "下单时间", "客户", "注册用户", "电话", "分类", "预算", "地址", "状态"]
for x, header in zip(order_columns, order_headers):
    draw.text((panel_x + x, row_y + 13), header, fill=muted, font=th_font)

orders = [
    [
        "2",
        "2026-06-05 22:11:26",
        "陈女士",
        "陈女士",
        "13800008888",
        "定制沙发",
        "5000-8000 元",
        "龙门县城某小区",
        "new",
        "购物车商品：贵妃位组合沙发 / 按尺寸报价\n客户说明：客厅宽 3.6 米，偏浅灰色科技布，需要送装。",
    ],
    [
        "1",
        "2026-06-05 21:30:18",
        "李先生",
        "未绑定",
        "13900006666",
        "购物车",
        "3000-5000 元",
        "惠州龙门",
        "new",
        "想看岩板餐桌六椅和电视柜组合，周末到店。",
    ],
]
for row_index, row in enumerate(orders):
    y = row_y + 42 + row_index * 116
    draw.line((panel_x, y, panel_x + panel_width, y), fill=border)
    for x, cell in zip(order_columns, row[:9]):
        draw.text((panel_x + x, y + 14), cell, fill=text, font=small_font)
    draw.text((panel_x + 24, y + 48), "需求", fill=muted, font=th_font)
    draw.multiline_text((panel_x + 78, y + 48), row[9], fill=text, font=small_font, spacing=5)

image.save(out)
print(out.resolve())
