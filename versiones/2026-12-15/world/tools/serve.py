"""Local dev server for the world prototype, with caching turned off.

Plain `python -m http.server` lets the browser cache the JS modules, so after an edit you can get a new
main.js next to an old data.js ("does not provide an export named ..."). This one sends no-store on everything.

Usage (from diemv/world):  python tools/serve.py [port] [root]     → http://127.0.0.1:8765/
       root defaults to diemv/world; pass .. to serve all of diemv (hero at /hero/, globe at /world/).
"""
import sys
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path


class NoCache(SimpleHTTPRequestHandler):
    def end_headers(self):
        self.send_header("Cache-Control", "no-store")
        super().end_headers()


if __name__ == "__main__":
    port = int(sys.argv[1]) if len(sys.argv) > 1 else 8765
    root = Path(sys.argv[2]).resolve() if len(sys.argv) > 2 else Path(__file__).resolve().parent.parent
    server = ThreadingHTTPServer(("127.0.0.1", port), partial(NoCache, directory=str(root)))
    print(f"Serving {root} at http://127.0.0.1:{port}/ (no cache)")
    server.serve_forever()
