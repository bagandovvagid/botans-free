"""Цены и сроки с сайта.

Владелец меняет их в админке сайта, бот раз в полчаса забирает новые. Если сайт
не отвечает, остаются последние известные, а сразу после запуска — prices.json.
"""
import asyncio
import json
import logging
import re
from pathlib import Path

import aiohttp

URL = "https://botansfree.ru/wp-json/botansfree/v1/pricing"
EVERY = 30 * 60
FILE = Path(__file__).with_name("prices.json")

log = logging.getLogger(__name__)
_tiers: dict[str, list[dict]] = json.loads(FILE.read_text(encoding="utf-8"))


def parse(data: dict) -> dict[str, list[dict]]:
    """Ответ сайта -> {slug: [{label, price, days, text}]}. Мусор пропускаем."""
    result = {}
    for bot in data.get("bots", []):
        tiers = [
            {
                # Текст из админки попадёт в HTML-сообщение: убираем разметку.
                "label": re.sub(r"[<>&]", "", str(t["label"])),
                "price": int(t["price"]),
                "days": max(1, round(float(t["days"]))),
                "text": re.sub(r"[<>&]", "", str(t.get("text", ""))),
            }
            for t in bot.get("tiers", [])
            if t.get("price")
        ]
        if tiers:
            result[str(bot["slug"])] = sorted(tiers, key=lambda t: t["price"])
    return result


async def refresh() -> None:
    timeout = aiohttp.ClientTimeout(total=15)
    async with aiohttp.ClientSession(timeout=timeout) as session, session.get(URL) as response:
        response.raise_for_status()
        fresh = parse(await response.json())
    if fresh:
        _tiers.update(fresh)


async def keep_fresh() -> None:
    while True:
        try:
            await refresh()
        except Exception as error:  # сайт недоступен: работаем на прежних ценах
            log.warning("Цены с сайта не обновились: %r", error)
        await asyncio.sleep(EVERY)


def tiers(slug: str) -> list[dict]:
    return _tiers.get(slug, [])


def money(value: int) -> str:
    return f"{value:,}".replace(",", "\u00a0") + "\u00a0₽"


def price_from(slug: str) -> str:
    found = tiers(slug)
    return f"от\u00a0{money(found[0]['price'])}" if found else "цена по запросу"


def lowest() -> str:
    return money(min(t[0]["price"] for t in _tiers.values()))


def days(count: int) -> str:
    one = count % 10 == 1 and count % 100 != 11
    return f"от\u00a0{count}\u00a0{'дня' if one else 'дней'}"
