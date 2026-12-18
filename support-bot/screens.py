"""Экраны бота: обложка, текст и кнопки. Здесь нет обращений к Telegram."""
from dataclasses import dataclass
from urllib.parse import quote

from aiogram.types import InlineKeyboardButton, InlineKeyboardMarkup

import prices
from catalog import BOTS, FAQ, GROUPS, STEPS, TASKS

SITE = "https://botansfree.ru"
EXPERT = "https://t.me/botansfree_person"


@dataclass
class Screen:
    cover: str
    text: str
    keyboard: InlineKeyboardMarkup


def go(text: str, data: str, style: str | None = None) -> InlineKeyboardButton:
    return InlineKeyboardButton(text=text, callback_data=data, style=style)


def link(text: str, url: str, style: str | None = None) -> InlineKeyboardButton:
    return InlineKeyboardButton(text=text, url=url, style=style)


def write(text: str, message: str = "", style: str | None = None) -> InlineKeyboardButton:
    """Чат с человеком. Сообщение уже будет в поле ввода, остаётся отправить."""
    return link(text, EXPERT + (f"?text={quote(message)}" if message else ""), style)


def rows(*lines: list[InlineKeyboardButton]) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=list(lines))


HOME = go("В меню", "back")


def menu() -> Screen:
    return Screen(
        "menu",
        "<b>Делаем Telegram-ботов под ключ</b>\n\n"
        f"Цены от {prices.lowest()}, простой бот готов примерно за сутки. "
        "Код остаётся у вас.\n\n"
        "Не знаете, какой нужен? Начните с подбора.",
        rows(
            [go("Подобрать бота", "pick", "primary")],
            [go("Каталог и цены", "catalog"), link("Калькулятор", f"{SITE}/calculator/")],
            [go("Как всё проходит", "steps"), go("Вопросы", "faq")],
            [write("Написать человеку")],
        ),
    )


def catalog() -> Screen:
    return Screen(
        "catalog",
        f"<b>Каталог</b>\n\nГотовых ботов: {len(BOTS)}. Выберите раздел. Любого доработаем под вашу задачу.",
        rows(
            *[[go(title, f"group:{key}")] for key, (title, _bots) in GROUPS.items()],
            [go("Помогите выбрать", "pick", "primary")],
            [HOME],
        ),
    )


def bot_buttons(keys: list[str]) -> list[list[InlineKeyboardButton]]:
    return [[go(f"{BOTS[k]['name']} · {prices.price_from(BOTS[k]['slug'])}", f"bot:{k}")] for k in keys]


def group(key: str) -> Screen | None:
    if key not in GROUPS:
        return None
    title, keys = GROUPS[key]
    about = "\n\n".join(f"<b>{BOTS[k]['name']}</b>\n{BOTS[k]['about']}" for k in keys)
    return Screen("catalog", f"<b>{title}</b>\n\n{about}", rows(*bot_buttons(keys), [go("К разделам", "catalog"), HOME]))


def bot(key: str) -> Screen | None:
    item = BOTS.get(key)
    if item is None:
        return None
    found = prices.tiers(item["slug"])
    blocks = [f"<b>{item['name']}</b>\n{item['about']}"]
    buttons = []
    for index, tier in enumerate(found):
        line = f"<b>{tier['label']}</b>, {prices.money(tier['price'])}, {prices.days(tier['days'])}"
        blocks.append(f"{line}\n{tier['text']}".rstrip())
        # Полная комплектация выделена: её чаще всего и имеют в виду.
        main = index == len(found) - 1
        buttons.append([
            write(
                f"Заказать «{tier['label']}» · {prices.money(tier['price'])}",
                f"Здравствуйте! Хочу заказать: {item['name']}, «{tier['label']}» ({prices.money(tier['price'])}).",
                "primary" if main else None,
            )
        ])
    if not found:
        buttons.append([write("Узнать цену", f"Здравствуйте! Интересует {item['name']}.", "primary")])
    blocks.append(f"<blockquote expandable><b>Почему такая цена</b>\n{item['why']}</blockquote>")
    section = next(k for k, (_title, keys) in GROUPS.items() if key in keys)
    return Screen(
        key,
        "\n\n".join(blocks),
        rows(
            *buttons,
            [link("Посчитать с доп. функциями", f"{SITE}/calculator/?bot={item['slug']}")],
            [link("Подробнее на сайте", f"{SITE}/catalog/{item['slug']}/")],
            [go("Похожие", f"group:{section}"), HOME],
        ),
    )


def pick() -> Screen:
    return Screen(
        "pick",
        "<b>Что должен делать бот?</b>\n\nВыберите самое важное, остальное можно добавить потом.",
        rows(
            *[[go(title, f"task:{key}")] for key, (title, _bots) in TASKS.items()],
            [write("Другое, расскажу сам", "Здравствуйте! Нужен бот. Задача: ")],
            [HOME],
        ),
    )


def pick_budget(task: str) -> Screen | None:
    if task not in TASKS:
        return None
    return Screen(
        "pick",
        f"<b>{TASKS[task][0]}</b>\n\nЧто для вас важнее?",
        rows(
            [go("Быстро и недорого", f"best:{task}:0")],
            [go("Больше возможностей", f"best:{task}:1")],
            [go("Назад", "pick"), HOME],
        ),
    )


def best(task: str, full: bool) -> Screen | None:
    if task not in TASKS:
        return None
    lines, buttons = [], []
    for place, key in enumerate(TASKS[task][1]):
        item = BOTS[key]
        found = prices.tiers(item["slug"])
        if not found:
            continue
        tier = found[-1] if full else found[0]
        lines.append(
            f"<b>{item['name']}</b>, «{tier['label']}»\n"
            f"{prices.money(tier['price'])}, {prices.days(tier['days'])}. {tier['text']}"
        )
        buttons.append([go(f"{item['name']} · {prices.money(tier['price'])}", f"bot:{key}", "primary" if place == 0 else None)])
    return Screen(
        "pick",
        "<b>Вам подойдёт</b>\n\n" + "\n\n".join(lines) + "\n\nПервый вариант ближе всего к задаче.",
        rows(
            *buttons,
            [write("Обсудить с человеком", f"Здравствуйте! Нужен бот. Задача: {TASKS[task][0].lower()}.")],
            [go("Выбрать заново", "pick"), HOME],
        ),
    )


def steps() -> Screen:
    text = "\n\n".join(f"<b>{i}. {title}</b>\n{about}" for i, (title, about) in enumerate(STEPS, 1))
    return Screen(
        "steps",
        f"<b>Как всё проходит</b>\n\n{text}",
        rows([write("Начать с разговора", "Здравствуйте! Хочу обсудить бота. Задача: ", "primary")], [go("Подобрать бота", "pick")], [HOME]),
    )


def faq() -> Screen:
    return Screen(
        "faq",
        "<b>Вопросы и ответы</b>\n\nНе нашли свой? Просто напишите человеку, обычно отвечаем в течение суток.",
        rows(*[[go(question, f"faq:{key}")] for key, (question, _answer) in FAQ.items()], [write("Задать свой вопрос")], [HOME]),
    )


def answer(key: str) -> Screen | None:
    if key not in FAQ:
        return None
    question, text = FAQ[key]
    return Screen("faq", f"<b>{question}</b>\n\n{text}", rows([go("Другие вопросы", "faq"), HOME], [write("Спросить подробнее")]))


def found(keys: list[str]) -> Screen:
    return Screen(
        "pick",
        "<b>Похоже, вам нужно это</b>\n\nОткройте, чтобы увидеть состав, цену и срок.",
        rows(*bot_buttons(keys), [go("Подобрать по шагам", "pick")], [write("Написать человеку"), HOME]),
    )


def lost(text: str) -> Screen:
    return Screen(
        "menu",
        "<b>Я бот и понимаю не всё</b>\n\n"
        "Ваше сообщение никто не увидит. Нажмите «Переслать человеку», и оно уже будет в поле ввода. "
        "Или выберите бота сами.",
        rows([write("Переслать человеку", text[:300], "primary")], [go("Подобрать бота", "pick"), go("Каталог", "catalog")], [HOME]),
    )
