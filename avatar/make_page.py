"""Собирает страницу, с которой снимается видео логотипа для аватарки.

    python3 avatar/make_page.py /tmp/avatar.html

Движок берётся из темы сайта (assets/js/hero3d.js). Все движения подогнаны под
LOOP секунд, поэтому последний кадр переходит в первый без скачка.
На странице есть функция shot(номер кадра, размер, "orbits" | "logo"), она
возвращает готовый кадр картинкой JPEG.
"""
import sys
from pathlib import Path

LOOP = 9.5
FPS = 60
ENGINE = Path(__file__).resolve().parents[1] / "botansfree-wp/wp-content/themes/botansfree/assets/js/hero3d.js"

PAGE = """<!doctype html><meta charset="utf-8"><style>body{margin:0;background:#0d1017}[data-hero-3d]{width:540px;height:540px}canvas{width:100%;height:100%}</style>
<div data-hero-3d><canvas></canvas></div>
<script>window.LOOP = __LOOP__; window.FOV = 0.5; window.ORBITS = true; window.SIZE = 1080;</script>
<script>__ENGINE__</script>
<script>
const out = document.createElement('canvas');
function shot(n, size, mode) {
	window.ORBITS = mode === 'orbits';
	window.FOV = window.ORBITS ? 0.5 : 0.39;
	window.SIZE = size;
	const p = n / (__LOOP__ * __FPS__);
	const a = p * Math.PI * 4;            // два оборота за видео
	const { look, spin, scene } = window.bfHero;
	const turn = a - 0.36 * Math.sin(2 * a); // медленнее анфас, быстрее ребром
	look.yaw = 0.3 * Math.sin(a);           // от него зависят тени между витками
	look.pitch = 0.1 + 0.07 * Math.sin(a);
	spin.angle = turn - look.yaw;
	scene.draw(p * __LOOP__, 1);
	if (out.width !== size) { out.width = size; out.height = size; }
	const c = out.getContext('2d');
	const g = c.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size * 0.62);
	g.addColorStop(0, '#1d3f86'); g.addColorStop(0.45, '#14254c'); g.addColorStop(1, '#0c1120');
	c.fillStyle = g; c.fillRect(0, 0, size, size);
	c.drawImage(document.querySelector('canvas'), 0, 0, size, size);
	return out.toDataURL('image/jpeg', 0.96);
}
</script>"""


def main() -> None:
    js = ENGINE.read_text(encoding="utf-8")

    def swap(a: str, b: str) -> None:
        nonlocal js
        assert a in js, a
        js = js.replace(a, b)

    turn = "(6.283185307 / window.LOOP)"
    swap("Math.sin(time * 0.9)", f"Math.sin(time * {turn})")
    swap("Math.sin(time * 1.1 + i)", f"Math.sin(time * {turn} * 2.0 + i)")
    swap("Math.sin(time * 0.8 + i * 2)", f"Math.sin(time * {turn} + i * 2)")
    swap("Math.sin(time * 0.7 + i * 1.7)", f"Math.sin(time * {turn} + i * 1.7)")
    swap("speed: 0.22,", f"speed: {turn},")
    swap("speed: -0.15,", f"speed: -{turn},")
    swap("uTime * 0.2)", f"uTime * {2 / LOOP:.7f})")
    swap("uTime * 4.0", f"uTime * {6 * 6.283185307 / LOOP:.7f}")
    swap("uTime * (uMode < 0.5 ? 0.05 : -0.04)", f"uTime * (uMode < 0.5 ? {1 / LOOP:.7f} : -{1 / LOOP:.7f})")
    # Логотип крутится сам, кольца только чуть наклоняются.
    swap("rotX(-look.pitch * 0.45), rotY(look.yaw * 0.45)", "rotX(-look.pitch * 0.45), rotY(0)")
    swap("rotY(look.yaw * 1.1 + ", "rotY(")
    swap("const FOV = 0.5;\n", "")
    swap("const f = 1 / Math.tan(FOV / 2);\n", "")
    swap("const proj = new Float32Array([f, 0, 0, 0, 0, f, 0, 0,", "const projection = (f) => new Float32Array([f, 0, 0, 0, 0, f, 0, 0,")
    swap("const draw = (time, enter) => {", "const draw = (time, enter) => {\n\t\t\tconst proj = projection(1 / Math.tan(window.FOV / 2));")
    swap("Math.round(canvas.clientWidth * ratio)", "window.SIZE")
    swap("\t\t\tSATELLITES.forEach((s, i) => {", "\t\t\t(window.ORBITS ? SATELLITES : []).forEach((s, i) => {")
    swap("\t\t\tRINGS.forEach((s, i) => {\n\t\t\t\tgl.uniform1f", "\t\t\t(window.ORBITS ? RINGS : []).forEach((s, i) => {\n\t\t\t\tgl.uniform1f")
    swap("premultipliedAlpha: true,", "premultipliedAlpha: true, preserveDrawingBuffer: true,")
    # Без собственного цикла: кадры рисует shot().
    swap("\telse start();\n", "")
    swap("if (/[?&]bf_intro=1/.test(location.search)) ", "")
    Path(sys.argv[1]).write_text(
        PAGE.replace("__LOOP__", str(LOOP)).replace("__FPS__", str(FPS)).replace("__ENGINE__", js), encoding="utf-8"
    )
    print(int(LOOP * FPS))


if __name__ == "__main__":
    main()
