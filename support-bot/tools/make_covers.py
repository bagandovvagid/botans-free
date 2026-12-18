"""Собирает страницу, на которой рисуются обложки бота (папка covers/).

Обложки — те же 3D-фигуры, что и на первом экране сайта: берём движок из темы
(assets/js/hero3d.js) и добавляем к нему фигуры для каждого вида бота.

    python3 tools/make_covers.py /tmp/covers.html

Откройте страницу в браузере с ?c=<имя> (окно 1280×640) и сохраните снимок в
covers/<имя>.jpg. Список имён — словарь COVERS ниже.
"""
import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
ENGINE = HERE.parents[1] / "botansfree-wp/wp-content/themes/botansfree/assets/js/hero3d.js"

# имя: (заголовок, подпись, фигура)
COVERS = {
    "menu": ("Боты под ключ", "Подбор, цены и заказ", "logo"),
    "catalog": ("Каталог", "Все сценарии и цены", "orbit"),
    "pick": ("Подбор бота", "Два вопроса, и готово", "pick"),
    "faq": ("Вопросы и ответы", "Сроки, оплата, поддержка", "bubble"),
    "steps": ("Как всё проходит", "От идеи до запуска", "plane"),
    "support": ("Бот поддержки", "Отвечает сразу и ничего не теряет", "bubble"),
    "moderator": ("Модератор чата", "Порядок в чате круглые сутки", "shield"),
    "broadcast": ("Бот рассылок", "Нужное сообщение нужным людям", "plane"),
    "archiver": ("Бот-архиватор", "Сохраняет удалённое и изменённое", "box"),
    "booking": ("Бот записи", "Клиенты записываются сами", "calendar"),
    "paywall": ("Доступ к каналу", "Подписка с автоматической выдачей", "ticket"),
    "ai": ("ИИ-бот", "Отвечает по вашим материалам", "robot"),
    "community": ("Геймификация", "Баллы, уровни и награды в чате", "trophy"),
    "shop": ("Бот-магазин", "От витрины до оплаты в Telegram", "bag"),
    "monitoring": ("Мониторинг", "Следит за площадками вместо вас", "radar"),
    "docs": ("ИИ-документы", "С фотографии сразу в шаблон", "page"),
    "miniapp": ("Mini App", "Приложение прямо в Telegram", "phone"),
}

BLUE = [[0, "#6cc0ff"], [0.4, "#3d95ff"], [0.7, "#2a78ff"], [1, "#1f5cf0"]]
MINT = [[0, "#8ff5cb"], [0.4, "#52e6d0"], [0.7, "#27c8e8"], [1, "#1aa6f5"]]
PAPER = [[0, "#f6f9fd"], [0.4, "#eef2f8"], [0.7, "#e2e9f3"], [1, "#d3ddec"]]
CYAN = [[0, "#3affdf"], [0.4, "#05e6ff"], [0.7, "#03b2ff"], [1, "#1a80ff"]]


def rounded(x0, y0, x1, y1, r):
    k = r * 0.3
    return [
        [x0 + r, y0, 1], [x1 - r, y0, 1], [x1 - k, y0 + k, 1], [x1, y0 + r, 1], [x1, y1 - r, 1], [x1 - k, y1 - k, 1],
        [x1 - r, y1, 1], [x0 + r, y1, 1], [x0 + k, y1 - k, 1], [x0, y1 - r, 1], [x0, y0 + r, 1], [x0 + k, y0 + k, 1],
    ]


def circle(cx, cy, r, n=28):
    from math import cos, pi, sin
    return [[round(cx + r * cos(2 * pi * i / n), 1), round(cy + r * sin(2 * pi * i / n), 1), 1] for i in range(n)]


EXTRA = {
    "shield": (5, [[256, 36], [330, 74, 1], [440, 92], [440, 250, 1], [420, 340, 1], [360, 420, 1], [256, 478], [152, 420, 1], [92, 340, 1], [72, 250, 1], [72, 92], [182, 74, 1]], MINT),
    "box": (6, rounded(50, 92, 462, 428, 44), BLUE),
    "ticket": (7, [[70, 130], [442, 130], [476, 160, 1], [476, 200], [440, 220, 1], [428, 256, 1], [440, 292, 1], [476, 312], [476, 352, 1], [442, 382], [70, 382], [36, 352, 1], [36, 312], [72, 292, 1], [84, 256, 1], [72, 220, 1], [36, 200], [36, 160, 1]], MINT),
    "robot": (8, [[232, 96], [232, 44], [280, 44], [280, 96], [390, 96, 1], [446, 112, 1], [462, 168, 1], [462, 220], [492, 220], [492, 330], [462, 330], [462, 372, 1], [446, 428, 1], [390, 444, 1], [122, 444, 1], [66, 428, 1], [50, 372, 1], [50, 330], [20, 330], [20, 220], [50, 220], [50, 168, 1], [66, 112, 1], [122, 96, 1]], CYAN),
    "trophy": (9, [[120, 50], [392, 50], [392, 92], [470, 92], [466, 170, 1], [430, 230, 1], [372, 254, 1], [336, 308, 1], [286, 340], [286, 392], [350, 404, 1], [372, 452], [140, 452], [162, 404, 1], [226, 392], [226, 340], [176, 308, 1], [140, 254, 1], [82, 230, 1], [46, 170, 1], [42, 92], [120, 92]], CYAN),
    "bag": (10, [[96, 150], [416, 150], [452, 416, 1], [436, 462, 1], [400, 472, 1], [112, 472, 1], [76, 462, 1], [60, 416, 1]], BLUE),
    "radar": (11, circle(256, 256, 214), PAPER),
    "page": (12, [[96, 34], [318, 34], [420, 136], [420, 478], [96, 478]], PAPER),
    "phone": (13, rounded(128, 20, 384, 492, 46), BLUE),
}

DETAILS = """
					} else if (kind < 5.5) {
						vec2 q = p - vec2(236.0, 318.0);
						float s1 = length(q - vec2(-1.0, -1.0) * clamp(dot(q, vec2(-0.5, -0.5)), 0.0, 72.0));
						float s2 = length(q - vec2(0.64, -0.77) * clamp(dot(q, vec2(0.64, -0.77)), 0.0, 176.0));
						base = mix(base, vec3(1.0), smoothstep(22.0, 17.0, min(s1, s2)));
					} else if (kind < 6.5) {
						base *= 1.0 - 0.45 * smoothstep(5.0, 2.0, abs(p.y - 206.0));
						base = mix(base, vec3(1.0), rect(p, vec2(256.0, 270.0), vec2(62.0, 15.0), 15.0));
					} else if (kind < 7.5) {
						vec2 q = p - vec2(280.0, 256.0);
						float an = atan(q.x, -q.y);
						base = mix(base, vec3(1.0), smoothstep(78.0, 73.0, length(q) * (1.0 + 0.62 * abs(sin(an * 2.5)))));
						base *= 1.0 - 0.5 * smoothstep(4.0, 1.5, abs(p.x - 150.0)) * step(0.5, fract(p.y / 28.0));
					} else if (kind < 8.5) {
						base = mix(base, vec3(0.04, 0.12, 0.24), rect(p, vec2(256.0, 250.0), vec2(158.0, 82.0), 50.0));
						float wink = 1.0;
						base = mix(base, vec3(0.6, 1.0, 0.95), disc(p, vec2(186.0, 250.0), 30.0) + disc(p, vec2(326.0, 250.0), 30.0) * wink);
						base = mix(base, vec3(0.04, 0.12, 0.24), rect(p, vec2(256.0, 382.0), vec2(62.0, 9.0), 9.0));
					} else if (kind < 9.5) {
						vec2 q = p - vec2(256.0, 168.0);
						float an = atan(q.x, -q.y);
						base = mix(base, vec3(1.0), smoothstep(70.0, 65.0, length(q) * (1.0 + 0.62 * abs(sin(an * 2.5)))));
					} else if (kind < 10.5) {
						vec2 q = p - vec2(256.0, 226.0);
						float ring = abs(length(q) - 76.0);
						base = mix(base, vec3(1.0), smoothstep(15.0, 11.0, ring) * step(0.0, q.y) + disc(p, vec2(180.0, 224.0), 14.0) + disc(p, vec2(332.0, 224.0), 14.0));
					} else if (kind < 11.5) {
						vec2 q = p - vec2(256.0);
						float l = length(q);
						base = mix(base, vec3(0.05, 0.16, 0.36), smoothstep(186.0, 181.0, l));
						float rings = smoothstep(4.0, 1.5, abs(l - 60.0)) + smoothstep(4.0, 1.5, abs(l - 118.0)) + smoothstep(4.0, 1.5, abs(l - 172.0));
						base = mix(base, vec3(0.25, 0.62, 1.0), rings * 0.8);
						float sweep = fract((atan(q.y, q.x) + 0.9) / 6.28318);
						base += vec3(0.1, 0.75, 0.95) * pow(sweep, 5.0) * 0.8 * smoothstep(184.0, 180.0, l);
						base = mix(base, vec3(0.55, 1.0, 0.8), disc(p, vec2(318.0, 176.0), 17.0) + disc(p, vec2(186.0, 318.0), 12.0));
					} else if (kind < 12.5) {
						float corner = step(318.0, p.x) * step(p.y, 136.0);
						base = mix(base, vec3(0.3, 0.6, 1.0), corner);
						base = mix(base, vec3(0.16, 0.47, 1.0), rect(p, vec2(206.0, 128.0), vec2(70.0, 14.0), 14.0));
						for (int i = 0; i < 5; i++) base = mix(base, vec3(0.62, 0.7, 0.82), rect(p, vec2(i == 4 ? 212.0 : 258.0, 206.0 + 50.0 * float(i)), vec2(i == 4 ? 76.0 : 122.0, 9.0), 9.0));
					} else if (kind < 13.5) {
						base = mix(base, vec3(0.95, 0.97, 1.0), rect(p, vec2(256.0, 256.0), vec2(106.0, 204.0), 26.0));
						base = mix(base, vec3(0.16, 0.47, 1.0), rect(p, vec2(256.0, 126.0), vec2(86.0, 52.0), 16.0));
						for (int i = 0; i < 4; i++) base = mix(base, i == 1 ? vec3(0.2, 0.85, 0.7) : vec3(0.78, 0.85, 0.94), rect(p, vec2(212.0 + 88.0 * float(i % 2), 236.0 + 88.0 * float(i / 2)), vec2(38.0), 13.0));
						base = mix(base, vec3(0.1, 0.16, 0.28), rect(p, vec2(256.0, 418.0), vec2(82.0, 22.0), 14.0));
"""

PAGE = """<!doctype html><meta charset="utf-8">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500&family=Manrope:wght@700&subset=cyrillic">
<style>
*{box-sizing:border-box;margin:0}body{width:1280px;height:640px;overflow:hidden;background:#151514;color:#f0efea;position:relative}
body::before{content:"";position:absolute;right:-60px;top:-110px;width:860px;height:860px;background:radial-gradient(closest-side,rgba(47,123,255,.34),transparent)}
[data-hero-3d]{position:absolute;right:-20px;top:-70px;width:780px;height:780px}canvas{width:100%;height:100%}
h1{position:absolute;left:72px;top:236px;width:620px;font:700 84px/1.02 Manrope;letter-spacing:-.035em}
h1 small{display:block;margin-top:24px;font:400 34px/1.3 Onest;letter-spacing:0;color:#bfbeb7}
b{position:absolute;left:72px;top:64px;font:700 34px/1 Manrope;letter-spacing:-.02em}
</style><b>BotansFree</b><h1></h1>
<div data-tilt><div data-hero-3d><canvas></canvas></div></div>
<script>window.COVERS = __COVERS__; window.NAMES = __NAMES__;
const c = COVERS[new URLSearchParams(location.search).get('c') || 'menu'];
document.querySelector('h1').innerHTML = c[0] + '<small>' + c[1] + '</small>';</script>
<script>__ENGINE__</script>"""


def main() -> None:
    js = ENGINE.read_text(encoding="utf-8")

    def swap(a: str, b: str) -> None:
        nonlocal js
        assert a in js, a
        js = js.replace(a, b, 1)

    shapes = [
        {"pts": pts, "z": [0, 0], "axis": [80, 40, 400, 470], "stops": stops, "kind": kind}
        for kind, pts, stops in EXTRA.values()
    ]
    swap("\tconst LOGO_PLATES = 5;", f"\tSHAPES.push(...{json.dumps(shapes)});\n\tconst LOGO_PLATES = 5;")
    swap("\t\t\t\t\t} else {\n\t\t\t\t\t\tfloat fold", "\t\t\t\t\t} else if (kind < 4.5) {\n\t\t\t\t\t\tfloat fold")
    swap("abs(p.y - fold)) * 0.55);\n", "abs(p.y - fold)) * 0.55);" + DETAILS)
    names = {"bubble": 5, "card": 6, "calendar": 7, "plane": 8}
    names.update({name: 9 + i for i, name in enumerate(EXTRA)})
    # Один неподвижный кадр: крупная фигура в центре, остальные на кольцах.
    swap("const draw = (time, enter) => {", "const draw = (time, enter) => {\n\t\t\tconst hero = NAMES[c[2]];")
    swap(
        "\t\t\tgl.drawArrays(gl.TRIANGLES, ranges[0][0], ranges[LOGO_PLATES - 1][0] + ranges[LOGO_PLATES - 1][1]);",
        "\t\t\tif (hero) {\n\t\t\t\tgl.uniformMatrix4fv(plate.u('uModel'), false, chain(camera, rotX(-look.pitch), rotY(look.yaw), rotZ(-0.07), size(2.05 / 512)));\n"
        "\t\t\t\tgl.drawArrays(gl.TRIANGLES, ranges[hero][0], ranges[hero][1]);\n\t\t\t} else {\n"
        "\t\t\t\tgl.drawArrays(gl.TRIANGLES, ranges[0][0], ranges[LOGO_PLATES - 1][0] + ranges[LOGO_PLATES - 1][1]);\n\t\t\t}",
    )
    swap("\t\t\tSATELLITES.forEach((s, i) => {", "\t\t\t(hero ? [] : SATELLITES).forEach((s, i) => {")
    swap("if (reduce.matches) {", "if (true) {")
    swap("look.yaw = -0.32;\n\t\t\tlook.pitch = 0.12;", "look.yaw = c[2] === 'orbit' ? 0.34 : -0.3;\n\t\t\tlook.pitch = -0.04;")
    swap("scene.draw(1.2, 1)", "scene.draw(c[2] === 'orbit' ? 9.2 : c[2] === 'pick' ? 5.1 : 2.4, 1)")
    html = PAGE.replace("__COVERS__", json.dumps(COVERS, ensure_ascii=False)).replace("__NAMES__", json.dumps(names)).replace("__ENGINE__", js)
    Path(sys.argv[1]).write_text(html, encoding="utf-8")
    print(" ".join(COVERS))


if __name__ == "__main__":
    main()
