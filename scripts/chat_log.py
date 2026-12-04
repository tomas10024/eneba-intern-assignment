"""Turns the saved Claude Code transcript into docs/ai-chat-log.md (decisions 70, 144 and 145).

Usage: python -I chat_log.py TRANSCRIPT OUTPUT --email EMAIL --user WINDOWS_USER
Messages from the owner and the AI are kept in full, each tool call becomes one line, tool outputs,
hidden reasoning and pictures are left out. The owner's email and Windows user name are removed.
"""
import argparse
import json
import re
from datetime import datetime

parser = argparse.ArgumentParser()
parser.add_argument('transcript')
parser.add_argument('output')
parser.add_argument('--email', required=True)
parser.add_argument('--user', required=True)
args = parser.parse_args()

SKIP_PREFIXES = (
    '<system-reminder>', '<command-name>', '<local-command', '[SYSTEM NOTIFICATION', '<task-notification>',
    'The user hasn\'t heard from you', 'Caveat:', '[Request interrupted',
)
SUMMARY_PREFIX = 'This session is being continued from a previous conversation'
HIDDEN_TOOLS = {'mcp__ccd_turn__update_plan', 'ToolSearch', 'mcp__visualize__read_me', 'mcp__ccd_session__mark_chapter'}


def scrub(text: str) -> str:
    user = re.escape(args.user)
    text = re.sub(re.escape(args.email), '[email removed]', text, flags=re.I)
    # C:\Users\name, C:\\Users\\name, /c/Users/name, C--Users-name (the transcript folder name)
    text = re.sub(r'([Uu]sers(?:\\\\|\\|/|-))' + user + r'(?=$|[\\/\-"\'\s`:)\]])', r'\1[user]', text)
    # This script's own command, quoted in the conversation
    text = re.sub(r'(--user\s+)' + user + r'\b', r'\1[user]', text)
    return text


def strip_reminders(text: str) -> str:
    return re.sub(r'<system-reminder>.*?</system-reminder>', '', text, flags=re.S).strip()


def tool_line(block: dict) -> str | None:
    name, given = block.get('name', ''), block.get('input') or {}
    if name in HIDDEN_TOOLS:
        return None
    short = name.split('__')[-1]
    if name in ('Bash', 'PowerShell'):
        return f'Ran: {given.get("description") or given.get("command", "")[:120]}'
    if name in ('Read', 'Edit', 'Write'):
        verb = {'Read': 'Read', 'Edit': 'Edited', 'Write': 'Wrote'}[name]
        path = given.get('file_path', '')
        path = re.sub(r'^.*?eneba-intern-assignment[\\/]', '', path)
        return f'{verb}: {path}'
    if name in ('Grep', 'Glob'):
        return f'Searched for: {given.get("pattern", "")}'
    if name in ('WebSearch', 'WebFetch'):
        return f'Web: {given.get("query") or given.get("url", "")}'
    if name == 'Agent':
        return f'Helper agent: {given.get("description", "")}'
    if name == 'Skill':
        return f'Skill: {given.get("skill", "")}'
    if name == 'mcp__ccd_turn__wrap_up':
        return None  # shown as its own paragraph
    if 'Browser' in name or 'claude-in-chrome' in name:
        if short == 'browser_batch':
            steps = [step.get('name', '') for step in given.get('actions', [])]
            return f'Browser: {len(steps)} steps ({", ".join(sorted(set(steps)))})'
        detail = given.get('url') or given.get('action_summary') or given.get('action') or given.get('query') or ''
        return f'Browser {short}: {detail}'.rstrip(': ')
    return f'Tool {short}'


def ask_text(block: dict) -> str:
    lines = ['**AI asks:**', '']
    for question in (block.get('input') or {}).get('questions', []):
        lines.append(f'- {question.get("question", "")}')
        for option in question.get('options', []):
            lines.append(f'  - *{option.get("label", "")}*: {option.get("description", "")}')
    return '\n'.join(lines)


def when(stamp: str | None) -> datetime | None:
    return datetime.fromisoformat(stamp.replace('Z', '+00:00')) if stamp else None


out: list[str] = []
pending_tools: list[str] = []
asks: set[str] = set()
day = None


def flush_tools():
    if pending_tools:
        out.append('\n'.join(f'- {line}' for line in pending_tools))
        out.append('')
        pending_tools.clear()


def heading_for(stamp):
    global day
    moment = when(stamp)
    if moment and moment.date() != day:
        day = moment.date()
        flush_tools()
        out.append(f'## {moment.strftime("%A %d %B %Y").replace(" 0", " ")}')
        out.append('')


for raw in open(args.transcript, encoding='utf-8'):
    entry = json.loads(raw)
    if entry.get('isSidechain') or entry.get('type') not in ('user', 'assistant'):
        continue
    message = entry.get('message') or {}
    content = message.get('content')
    blocks = [{'type': 'text', 'text': content}] if isinstance(content, str) else content or []

    if entry['type'] == 'user':
        for block in blocks:
            if block.get('type') == 'tool_result' and block.get('tool_use_id') in asks:
                answer = block.get('content')
                answer = answer if isinstance(answer, str) else ' '.join(part.get('text', '') for part in answer or [])
                answer = answer.split('Read the answers carefully')[0].strip()
                picked = re.findall(r'"=("[^"]*"|[^,]*?)(?=, "|\.?$)', answer)
                picked = [one.strip('"') for one in picked]
                flush_tools()
                if picked:
                    out.append(scrub('**Owner answers:** ' + ' '.join(f'({n}) {one}' for n, one in enumerate(picked, 1))))
                else:
                    out.append(f'**Owner answers:** {scrub(answer)}')
                out.append('')
            if block.get('type') == 'image' and not entry.get('isMeta'):
                flush_tools()
                out.append('**Owner:** [image]')
                out.append('')
            if block.get('type') != 'text' or entry.get('isMeta'):
                continue
            text = block['text']
            if text.startswith(SUMMARY_PREFIX):
                heading_for(entry.get('timestamp'))
                flush_tools()
                out.append('<details><summary>The conversation got too long here. The AI continued from this summary it wrote of the part before.</summary>')
                out.append('')
                out.append(scrub(strip_reminders(text)))
                out.append('')
                out.append('</details>')
                out.append('')
                continue
            text = strip_reminders(text)
            if not text or text.startswith(SKIP_PREFIXES):
                continue
            heading_for(entry.get('timestamp'))
            flush_tools()
            out.append(f'**Owner:** {scrub(text)}')
            out.append('')
    else:
        heading_for(entry.get('timestamp'))
        for block in blocks:
            kind = block.get('type')
            if kind == 'text' and block.get('text', '').strip():
                flush_tools()
                out.append(f'**AI:** {scrub(block["text"].strip())}')
                out.append('')
            elif kind == 'tool_use':
                if block.get('name') == 'AskUserQuestion':
                    asks.add(block.get('id'))
                    flush_tools()
                    out.append(scrub(ask_text(block)))
                    out.append('')
                elif block.get('name') == 'mcp__ccd_turn__wrap_up':
                    flush_tools()
                    recap = (block.get('input') or {}).get('recap', '')
                    out.append(f'*AI summary box:* {scrub(recap)}')
                    out.append('')
                else:
                    line = tool_line(block)
                    if line:
                        pending_tools.append(scrub(line))
flush_tools()

header = """# AI chat log

The whole conversation with Claude (Claude Code, model Claude Opus) that planned and built Ameba, converted from the saved transcript (decisions 70, 144 and 145).

- **Owner** is the project owner, **AI** is Claude. Every message is complete.
- Each tool the AI used (shell commands, file edits, the browser) is one line; their outputs are left out.
- Left out: the AI's hidden reasoning, pictures (marked "[image]"), automatic notes from the app, the owner's email and Windows user name.
- Where the conversation got too long, the AI continued from a summary of the part before. Those summaries are kept, folded.

"""
open(args.output, 'w', encoding='utf-8', newline='\n').write(header + '\n'.join(out).rstrip() + '\n')
print('written', len(out), 'blocks')
