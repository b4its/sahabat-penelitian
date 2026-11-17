#!/usr/bin/env python3
"""
Reverse TCP Bridge - Container Listener
"""

import socket
import threading
import collections
import time
import select

CLIENT_PORT = 20128
WORKER_PORT = 20129

workers_lock = threading.Lock()
available_workers = collections.deque()

def pipe(src, dst):
    try:
        while True:
            r, _, _ = select.select([src], [], [], 30.0)
            if not r:
                break
            data = src.recv(65536)
            if not data:
                break
            dst.sendall(data)
    except Exception:
        pass
    finally:
        try: src.close()
        except Exception: pass
        try: dst.close()
        except Exception: pass

def accept_workers():
    server = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    server.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    server.bind(('0.0.0.0', WORKER_PORT))
    server.listen(64)
    while True:
        try:
            worker_sock, _ = server.accept()
            worker_sock.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)
            with workers_lock:
                available_workers.append(worker_sock)
        except Exception:
            time.sleep(0.05)

def get_fresh_worker(timeout=3.0):
    start = time.time()
    while time.time() - start < timeout:
        with workers_lock:
            while available_workers:
                sock = available_workers.pop()
                # Check if socket is still open
                try:
                    r, _, _ = select.select([sock], [], [], 0)
                    if r:
                        # Check if closed by peer
                        peek = sock.recv(1, socket.MSG_PEEK)
                        if not peek:
                            sock.close()
                            continue
                    return sock
                except Exception:
                    try: sock.close()
                    except Exception: pass
                    continue
        time.sleep(0.02)
    return None

def accept_clients():
    server = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    server.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    server.bind(('0.0.0.0', CLIENT_PORT))
    server.listen(64)
    while True:
        try:
            client_sock, _ = server.accept()
            client_sock.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)

            worker_sock = get_fresh_worker(timeout=3.0)
            if worker_sock:
                try:
                    worker_sock.sendall(b'A')
                    t1 = threading.Thread(target=pipe, args=(client_sock, worker_sock), daemon=True)
                    t2 = threading.Thread(target=pipe, args=(worker_sock, client_sock), daemon=True)
                    t1.start()
                    t2.start()
                except Exception:
                    client_sock.sendall(b"HTTP/1.1 502 Bad Gateway\r\n\r\n")
                    client_sock.close()
            else:
                client_sock.sendall(b"HTTP/1.1 503 Service Unavailable\r\nContent-Type: application/json\r\n\r\n{\"error\":\"Host bridge unavailable\"}")
                client_sock.close()
        except Exception:
            time.sleep(0.05)

if __name__ == '__main__':
    t_worker = threading.Thread(target=accept_workers, daemon=True)
    t_worker.start()
    accept_clients()
