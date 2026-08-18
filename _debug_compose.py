from pathlib import Path
import re

text = Path(r"d:\DockerSites\micro-ecommerce\docker-compose.yml").read_text(encoding="utf-8").replace("\r\n", "\n")
svc = "auth-service"
old = f"  {svc}:\n    build:\n      context: ./services/{svc}\n      dockerfile: Dockerfile\n"
new = f"  {svc}:\n    build:\n      context: .\n      dockerfile: services/{svc}/Dockerfile\n"
print("old found", old in text)
text2 = text.replace(old, new, 1)
pattern = rf"(  {re.escape(svc)}:\n)(.*?)(\n  [a-zA-Z0-9_-]+:\n|\nvolumes:\n|\nnetworks:\n)"
m = re.search(pattern, text2, flags=re.S)
print("match", bool(m))
if m:
    body = m.group(2)
    print("body start", repr(body[:200]))
    print("has ports literal", "\n    ports:\n" in body)
    print("ports idx", body.find("ports"))
    i = body.find("ports")
    print(repr(body[max(0, i - 5) : i + 25]))
    print("tail", repr(m.group(3)[:40]))
