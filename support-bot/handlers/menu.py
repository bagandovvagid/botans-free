import logging
from pathlib import Path

from aiogram import F, Router
from aiogram.exceptions import TelegramBadRequest
from aiogram.filters import Command, CommandObject, CommandStart
from aiogram.types import CallbackQuery, FSInputFile, InputMediaPhoto, Message

import screens
from catalog import BOTS, WORDS
from screens import Screen

router = Router()
log = logging.getLogger(__name__)

COVERS = Path(__file__).resolve().parents[1] / "covers"
# Telegram хранит отправленную картинку: второй раз шлём только её номер.
_cover_ids: dict[str, str] = {}

# Сайт открывает бота ссылкой t.me/botansfree_bot?start=bot_<slug>
START_LINKS = {f"bot_{bot['slug']}": key for key, bot in BOTS.items()}


def cover(name: str) -> str | FSInputFile:
    return _cover_ids.get(name) or FSInputFile(COVERS / f"{name}.jpg")


def remember(name: str, message: Message | bool) -> None:
    if isinstance(message, Message) and message.photo:
        _cover_ids[name] = message.photo[-1].file_id


async def send(message: Message, screen: Screen) -> None:
    sent = await message.answer_photo(cover(screen.cover), caption=screen.text, reply_markup=screen.keyboard)
    remember(screen.cover, sent)


async def show(callback: CallbackQuery, screen: Screen | None) -> None:
    """Меняет экран в том же сообщении, чтобы чат не зарастал."""
    await callback.answer()
    message = callback.message
    if screen is None or not isinstance(message, Message):
        return  # кнопка из очень старого сообщения
    if not message.photo:  # меню прежней версии, без картинки
        await send(message, screen)
        return
    try:
        edited = await message.edit_media(
            InputMediaPhoto(media=cover(screen.cover), caption=screen.text), reply_markup=screen.keyboard
        )
        remember(screen.cover, edited)
    except TelegramBadRequest as error:
        if "not modified" in str(error):  # нажали ту же кнопку дважды
            return
        log.warning("Экран %s не заменился: %s", screen.cover, error)
        await send(message, screen)


def guess(text: str) -> list[str]:
    """Какие боты подходят под обычное сообщение."""
    text = f"{text.lower().replace('ё', 'е')} "
    words = text.replace(",", " ").replace(".", " ").split()
    return [
        key
        for key, stems in WORDS.items()
        # Короткие слова вроде «ии» ищем целиком, иначе найдутся внутри других.
        if any((stem in words) if len(stem) < 3 else (stem in text) for stem in stems)
    ][:4]


@router.message(CommandStart())
async def cmd_start(message: Message, command: CommandObject) -> None:
    key = START_LINKS.get(command.args or "")
    await send(message, screens.bot(key) if key else screens.menu())


@router.message(Command("pick"))
async def cmd_pick(message: Message) -> None:
    await send(message, screens.pick())


@router.message(Command("catalog"))
async def cmd_catalog(message: Message) -> None:
    await send(message, screens.catalog())


@router.message(Command("faq"))
async def cmd_faq(message: Message) -> None:
    await send(message, screens.faq())


@router.message(Command("help"))
async def cmd_help(message: Message) -> None:
    await send(message, screens.menu())


@router.message(F.chat.type == "private")
async def any_text(message: Message) -> None:
    text = message.text or message.caption or ""
    keys = guess(text)
    await send(message, screens.found(keys) if keys else screens.lost(text))


@router.callback_query(F.data == "back")
async def on_menu(callback: CallbackQuery) -> None:
    await show(callback, screens.menu())


@router.callback_query(F.data == "catalog")
async def on_catalog(callback: CallbackQuery) -> None:
    await show(callback, screens.catalog())


@router.callback_query(F.data.startswith("group:"))
async def on_group(callback: CallbackQuery) -> None:
    await show(callback, screens.group(callback.data.split(":")[1]))


@router.callback_query(F.data.startswith("bot:"))
async def on_bot(callback: CallbackQuery) -> None:
    await show(callback, screens.bot(callback.data.split(":")[1]))


@router.callback_query(F.data == "pick")
async def on_pick(callback: CallbackQuery) -> None:
    await show(callback, screens.pick())


@router.callback_query(F.data.startswith("task:"))
async def on_task(callback: CallbackQuery) -> None:
    await show(callback, screens.pick_budget(callback.data.split(":")[1]))


@router.callback_query(F.data.startswith("best:"))
async def on_best(callback: CallbackQuery) -> None:
    task, _, full = callback.data.removeprefix("best:").partition(":")
    await show(callback, screens.best(task, full == "1"))


@router.callback_query(F.data == "steps")
async def on_steps(callback: CallbackQuery) -> None:
    await show(callback, screens.steps())


@router.callback_query(F.data == "faq")
async def on_faq(callback: CallbackQuery) -> None:
    await show(callback, screens.faq())


@router.callback_query(F.data.startswith("faq:"))
async def on_answer(callback: CallbackQuery) -> None:
    await show(callback, screens.answer(callback.data.split(":")[1]))


@router.callback_query()
async def on_unknown(callback: CallbackQuery) -> None:
    await callback.answer()
