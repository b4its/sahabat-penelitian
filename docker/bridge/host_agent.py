#!/usr/bin/env python3
"""
Reverse TCP Bridge - Host Agent
Maintains a steady pool of standby worker connections to sapenelitian-app:20129.
When activated, bridges traffic directly to 127.0.0.1:20128 on the host.
"""

import socket
import threading
import subprocess
import time

TARGET_HOST = '127.0.0.1'
TARGET_PORT = 20128
CONTAINER_WORKER_PORT = 20129
DESIRED_STANDBY = 5

def get_container_ip():
    try:
        cmd = ["docker", "inspect", "-f", "{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}", "sapenelitian-app"]
        ip = subprocess.check_output(cmd, text=True).strip()
        if ip:
            return ip
    except Exception:
        pass
    return "172.18.0.5"

def pipe(src, dst):
    try:
        while True:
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

def worker_thread(container_ip, standby_counter, counter_lock):
    with counter_lock:
        standby_counter[0] += 1
    
    try:
        c_sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        c_sock.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)
        c_sock.connect((container_ip, CONTAINER_WORKER_PORT))

        # Block waiting for activation signal 'A' from container
        act = c_sock.recv(1)
        with counter_lock:
            standby_counter[0] = max(0, standby_counter[0] - 1)

        if act != b'A':
            c_sock.close()
            return

        # Connect to local 9Router on host
        t_sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        t_sock.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)
        t_sock.connect((TARGET_HOST, TARGET_PORT))

        t1 = threading.Thread(target=pipe, args=(c_sock, t_sock), daemon=True)
        t2 = threading.Thread(target=pipe, args=(t_sock, c_sock), daemon=True)
        t1.start()
        t2.start()
        t1.join()
        t2.join()
    except Exception:
        with counter_lock:
            standby_counter[0] = max(0, standby_counter[0] - 1)
        try: c_sock.close()
        except Exception: pass

def main():
    standby_counter = [0]
    counter_lock = threading.Lock()

    while True:
        container_ip = get_container_ip()
        with counter_lock:
            current = standby_counter[0]

        needed = DESIRED_STANDBY - current
        if needed > 0:
            for _ in range(needed):
                t = threading.Thread(target=worker_thread, args=(container_ip, standby_counter, counter_lock), daemon=True)
                t.start()

        time.sleep(0.05)

if __name__ == '__main__':
    main()
