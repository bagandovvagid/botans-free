import asyncio
import os
import logging

from aiogram import Bot, Dispatcher
from aiogram.client.default import DefaultBotProperties
from aiogram.client.session.aiohttp import AiohttpSession
from aiogram.client.telegram import TelegramAPIServer
from aiogram.enums import ParseMode
from aiogram.types import BotCommand

import prices
from config import BOT_TOKEN
from handlers import menu

COMMANDS = [
    BotCommand(command="start", description="Главное меню"),
    BotCommand(command="pick", description="Подобрать бота под задачу"),
    BotCommand(command="catalog", description="Каталог и цены"),
    BotCommand(command="faq", description="Вопросы и ответы"),
]
ABOUT = (
    "Делаем Telegram-ботов под ключ: магазины, запись, поддержка, рассылки, ИИ.\n\n"
    "Здесь можно подобрать бота под задачу, узнать цену и срок и сразу заказать."
)
ABOUT_SHORT = "Подбор, цены и заказ Telegram-ботов под ключ. Сайт: botansfree.ru"


async def set_profile(bot: Bot) -> None:
    """Кнопка «Меню» и описание в профиле. Без них бот тоже работает."""
    try:
        await bot.set_my_commands(COMMANDS)
        await bot.set_my_description(ABOUT)
        await bot.set_my_short_description(ABOUT_SHORT)
    except Exception as error:
        logging.warning("Профиль бота не обновился: %r", error)


async def main() -> None:
    logging.basicConfig(level=logging.INFO)

    # TG_API_BASE — адрес прокси до Bot API: из РФ api.telegram.org заблокирован с 30.09.2026.
    session = AiohttpSession(api=TelegramAPIServer.from_base(os.getenv("TG_API_BASE") or "https://api.telegram.org"))
    session._connector_init["keepalive_timeout"] = 5  # простаивающие соединения до Cloudflare рвутся по дороге
    # Через прокси getUpdates иногда виснет: ждём не session.timeout + polling, а polling + 8 с.
    from aiogram.methods import GetUpdates
    _make_request = session.make_request

    async def _make_request_capped(bot, method, timeout=None):
        if isinstance(method, GetUpdates):
            timeout = (method.timeout or 0) + 8
        return await _make_request(bot, method, timeout=timeout)

    session.make_request = _make_request_capped
    bot = Bot(token=BOT_TOKEN, default=DefaultBotProperties(parse_mode=ParseMode.HTML), session=session)
    dp = Dispatcher()
    dp.include_router(menu.router)

    await bot.delete_webhook(drop_pending_updates=True)
    await set_profile(bot)
    refresher = asyncio.create_task(prices.keep_fresh())  # ссылка нужна, чтобы задачу не убрал сборщик мусора
    await dp.start_polling(bot, polling_timeout=int(os.getenv("TG_POLL_TIMEOUT") or 7))
    refresher.cancel()


if __name__ == "__main__":
    asyncio.run(main())
