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
    "menu": ("Боты<br>под ключ", "Подбор, цены и заказ", "logo"),
    "catalog": ("Каталог", "Все боты и цены", "orbit"),
    "pick": ("Подбор<br>бота", "Два вопроса, и готово", "pick"),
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
    "lead": ("Бот заявок", "Квиз вместо длинной анкеты", "board"),
    "giveaway": ("Розыгрыши", "Условия проверяет сам бот", "gift"),
    "loyalty": ("Бонусная карта", "Штампы и скидки в Telegram", "stamps"),
    "delivery": ("Доставка еды", "Меню, корзина и статус", "burger"),
    "course": ("Онлайн-школа", "Уроки, задания и прогресс", "cap"),
    "event": ("Мероприятия", "Запись и напоминания", "micro"),
    "autopost": ("Автопостинг", "Посты выходят сами", "nodes"),
    "review": ("Бот отзывов", "Недовольных видно сразу", "star"),
    "hr": ("Бот для найма", "Отклики и отбор", "badge"),
    "voice": ("Голосовые в текст", "С кратким итогом", "wave"),
}

BLUE = [[0, "#6cc0ff"], [0.4, "#3d95ff"], [0.7, "#2a78ff"], [1, "#1f5cf0"]]
MINT = [[0, "#8ff5cb"], [0.4, "#52e6d0"], [0.7, "#27c8e8"], [1, "#1aa6f5"]]
PAPER = [[0, "#f6f9fd"], [0.4, "#eef2f8"], [0.7, "#e2e9f3"], [1, "#d3ddec"]]
WARM = [[0, "#ffd58a"], [0.4, "#ffb950"], [0.7, "#f79a3c"], [1, "#e9822b"]]
GOLD = [[0, "#ffe28a"], [0.4, "#ffcf4d"], [0.7, "#ffb733"], [1, "#ff9d2e"]]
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
    "board": (14, [[112, 70, 1], [180, 70], [180, 34], [332, 34], [332, 70], [400, 70, 1], [428, 98, 1], [428, 450, 1], [400, 478, 1], [112, 478, 1], [84, 450, 1], [84, 98, 1]], PAPER),
    "gift": (15, [[40, 168], [150, 168], [112, 120, 1], [118, 62, 1], [176, 48, 1], [226, 84, 1], [256, 140], [286, 84, 1], [336, 48, 1], [394, 62, 1], [400, 120, 1], [362, 168], [472, 168], [472, 268], [440, 268], [440, 470], [72, 470], [72, 268], [40, 268]], BLUE),
    "stamps": (16, rounded(24, 108, 488, 404, 46), MINT),
    "burger": (17, [[40, 236], [52, 150, 1], [130, 78, 1], [256, 58, 1], [382, 78, 1], [460, 150, 1], [472, 236], [492, 262, 1], [484, 300, 1], [468, 318], [474, 356], [458, 420, 1], [400, 446, 1], [112, 446, 1], [54, 420, 1], [38, 356], [44, 318], [28, 300, 1], [20, 262, 1]], WARM),
    "cap": (18, [[256, 76], [500, 190], [470, 206], [470, 330], [446, 330], [446, 218], [392, 244], [392, 360, 1], [330, 412, 1], [256, 426, 1], [182, 412, 1], [120, 360, 1], [120, 244], [12, 190]], BLUE),
    "micro": (19, [[176, 120, 1], [196, 56, 1], [256, 28, 1], [316, 56, 1], [336, 120, 1], [336, 230, 1], [376, 230], [376, 262, 1], [340, 338, 1], [278, 364], [278, 430], [350, 430], [350, 478], [162, 478], [162, 430], [234, 430], [234, 364], [172, 338, 1], [136, 262, 1], [136, 230], [176, 230, 1]], CYAN),
    "nodes": (20, rounded(50, 50, 462, 462, 90), BLUE),
    "star": (21, [[256, 34], [322, 178], [480, 196], [362, 302], [394, 458], [256, 380], [118, 458], [150, 302], [32, 196], [190, 178]], GOLD),
    "badge": (22, [[116, 110], [216, 110], [216, 40], [296, 40], [296, 110], [396, 110, 1], [424, 138, 1], [424, 452, 1], [396, 480, 1], [116, 480, 1], [88, 452, 1], [88, 138, 1]], PAPER),
    "wave": (23, rounded(40, 90, 472, 422, 96), CYAN),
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
					} else if (kind < 14.5) {
						base = mix(base, vec3(0.16, 0.47, 1.0), rect(p, vec2(256.0, 66.0), vec2(76.0, 32.0), 12.0));
						for (int i = 0; i < 4; i++) {
							float y = 168.0 + 78.0 * float(i);
							base = mix(base, i < 3 ? vec3(0.1, 0.75, 0.55) : vec3(0.72, 0.79, 0.88), rect(p, vec2(146.0, y), vec2(24.0), 9.0));
							base = mix(base, vec3(0.62, 0.7, 0.82), rect(p, vec2(i == 1 ? 272.0 : 292.0, y), vec2(i == 1 ? 72.0 : 92.0, 10.0), 10.0));
							if (i < 3) {
								vec2 q = p - vec2(142.0, y + 9.0);
								float s1 = length(q - vec2(-0.7, -0.7) * clamp(dot(q, vec2(-0.7, -0.7)), 0.0, 12.0));
								float s2 = length(q - vec2(0.64, -0.77) * clamp(dot(q, vec2(0.64, -0.77)), 0.0, 26.0));
								base = mix(base, vec3(1.0), smoothstep(6.5, 4.0, min(s1, s2)));
							}
						}
					} else if (kind < 15.5) {
						base *= 1.0 - 0.35 * smoothstep(5.0, 2.0, abs(p.y - 268.0));
						base = mix(base, vec3(1.0), rect(p, vec2(256.0, 320.0), vec2(26.0, 190.0), 0.0) * 0.95);
						base = mix(base, vec3(0.75, 0.87, 1.0), smoothstep(172.0, 164.0, p.y) * 0.75);
					} else if (kind < 16.5) {
						for (int i = 0; i < 8; i++) {
							vec2 c = vec2(94.0 + 108.0 * float(i % 4), 200.0 + 112.0 * float(i / 4));
							vec2 q = p - c;
							float an = atan(q.x, -q.y);
							base = mix(base, vec3(1.0), disc(p, c, 40.0) * (i < 6 ? 1.0 : 0.4));
							if (i < 6) base = mix(base, vec3(1.0, 0.68, 0.16), smoothstep(30.0, 26.0, length(q) * (1.0 + 0.62 * abs(sin(an * 2.5)))));
						}
					} else if (kind < 17.5) {
						base = mix(base, vec3(0.34, 0.8, 0.42), rect(p, vec2(256.0, 252.0), vec2(300.0, 17.0), 0.0));
						base = mix(base, vec3(1.0, 0.83, 0.3), rect(p, vec2(256.0, 282.0), vec2(300.0, 13.0), 0.0));
						base = mix(base, vec3(0.5, 0.26, 0.16), rect(p, vec2(256.0, 322.0), vec2(300.0, 28.0), 0.0));
						vec2 seeds[5] = vec2[5](vec2(150.0, 150.0), vec2(214.0, 108.0), vec2(256.0, 168.0), vec2(306.0, 112.0), vec2(364.0, 152.0));
						for (int i = 0; i < 5; i++) base = mix(base, vec3(1.0, 0.96, 0.85), disc(vec2(p.x, seeds[i].y + (p.y - seeds[i].y) * 1.7), seeds[i], 13.0));
					} else if (kind < 18.5) {
						float brim = p.y - (190.0 + 0.467 * abs(p.x - 256.0) * -1.0 + 114.0);
						base *= 1.0 - 0.45 * smoothstep(6.0, 2.0, abs(brim));
						base *= brim > 0.0 ? 0.72 : 1.0;
						base = mix(base, vec3(1.0, 0.78, 0.25), disc(p, vec2(458.0, 318.0), 20.0) + rect(p, vec2(458.0, 258.0), vec2(6.0, 66.0), 4.0));
					} else if (kind < 19.5) {
						for (int i = 0; i < 3; i++) base = mix(base, vec3(0.03, 0.2, 0.42), rect(p, vec2(256.0, 96.0 + 46.0 * float(i)), vec2(54.0, 8.0), 8.0) * 0.8);
						base *= 1.0 - 0.4 * smoothstep(5.0, 2.0, abs(p.y - 240.0));
					} else if (kind < 20.5) {
						vec2 a = vec2(160.0, 256.0);
						for (int i = 0; i < 3; i++) {
							vec2 b = vec2(350.0, 146.0 + 110.0 * float(i));
							vec2 d = b - a;
							float l = length(p - a - d * clamp(dot(p - a, d) / dot(d, d), 0.0, 1.0));
							base = mix(base, vec3(0.75, 0.88, 1.0), smoothstep(9.0, 6.0, l));
						}
						for (int i = 0; i < 3; i++) base = mix(base, vec3(1.0), disc(p, vec2(350.0, 146.0 + 110.0 * float(i)), 34.0));
						base = mix(base, vec3(0.55, 1.0, 0.85), disc(p, a, 46.0));
					} else if (kind < 21.5) {
						base *= 1.0;
					} else if (kind < 22.5) {
						base = mix(base, vec3(0.16, 0.47, 1.0), rect(p, vec2(256.0, 76.0), vec2(40.0, 40.0), 8.0));
						base = mix(base, vec3(0.78, 0.86, 0.97), disc(p, vec2(256.0, 244.0), 86.0));
						base = mix(base, vec3(0.16, 0.47, 1.0), disc(p, vec2(256.0, 220.0), 34.0) + smoothstep(86.0, 82.0, length(p - vec2(256.0, 244.0))) * smoothstep(62.0, 58.0, length(p - vec2(256.0, 324.0))));
						base = mix(base, vec3(0.5, 0.6, 0.74), rect(p, vec2(256.0, 376.0), vec2(92.0, 11.0), 11.0));
						base = mix(base, vec3(0.72, 0.79, 0.88), rect(p, vec2(256.0, 420.0), vec2(62.0, 9.0), 9.0));
					} else if (kind < 23.5) {
						float hs[9] = float[9](22.0, 52.0, 34.0, 88.0, 110.0, 70.0, 94.0, 44.0, 24.0);
						for (int i = 0; i < 9; i++) base = mix(base, vec3(1.0), rect(p, vec2(104.0 + 38.0 * float(i), 256.0), vec2(10.0, hs[i]), 10.0));
"""

PAGE = """<!doctype html><meta charset="utf-8">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500&family=Manrope:wght@700&subset=cyrillic">
<style>
*{box-sizing:border-box;margin:0}body{width:1280px;height:640px;overflow:hidden;background:#151514;color:#f0efea;position:relative}
body::before{content:"";position:absolute;right:-60px;top:-110px;width:860px;height:860px;background:radial-gradient(closest-side,rgba(47,123,255,.34),transparent)}
[data-hero-3d]{position:absolute;right:-20px;top:-70px;width:780px;height:780px}canvas{width:100%;height:100%}
.wide [data-hero-3d]{right:-30px;top:-58px;width:756px;height:756px}.wide h1{top:200px;width:520px}
h1{position:absolute;left:72px;top:236px;width:620px;font:700 84px/1.02 Manrope;letter-spacing:-.035em}
h1 small{display:block;margin-top:24px;font:400 34px/1.3 Onest;letter-spacing:0;color:#bfbeb7}
b{position:absolute;left:72px;top:64px;font:700 34px/1 Manrope;letter-spacing:-.02em}
</style><b>BotansFree</b><h1></h1>
<div data-tilt><div data-hero-3d><canvas></canvas></div></div>
<script>window.COVERS = __COVERS__; window.NAMES = __NAMES__;
const POSES = { logo: [-0.258, 0.047, -0.661, 8.5], pick: [0.2, -0.07, 2.65, 4], orbit: [0.3, 0.05, 2.2, 9.2] };
const c = COVERS[new URLSearchParams(location.search).get('c') || 'menu'];
const POSE = POSES[c[2]] || [-0.3, -0.04, 0, 2.4];
if (POSES[c[2]]) document.documentElement.className = 'wide';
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
    # Ракурсы обложек с логотипом: поворот, наклон, сдвиг фигурок по кольцам, время.
    # Подобраны так, чтобы все четыре фигурки были видны. "logo" — кадр 510 видео
    # из папки avatar, его выбрал владелец.
    swap("look.yaw = -0.32;\n\t\t\tlook.pitch = 0.12;", "[look.yaw, look.pitch] = POSE;")
    swap("scene.draw(1.2, 1)", "scene.draw(POSE[3], 1)")
    swap("const a = s.at + time * rg.speed;", "const a = s.at + POSE[2] * Math.sign(rg.speed);")
    html = PAGE.replace("__COVERS__", json.dumps(COVERS, ensure_ascii=False)).replace("__NAMES__", json.dumps(names)).replace("__ENGINE__", js)
    Path(sys.argv[1]).write_text(html, encoding="utf-8")
    print(" ".join(COVERS))


if __name__ == "__main__":
    main()
