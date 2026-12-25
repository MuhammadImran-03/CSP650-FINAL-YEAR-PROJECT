import sys
import re
import json
import html
from collections import deque
from urllib.parse import urlparse, parse_qs, urlencode, urlunparse, urljoin
import requests
import urllib3

urllib3.disable_warnings(urllib3.exceptions.InsecureRequestWarning)

XSS_PAYLOADS = [
    "<script>alert('FYP_XSS_1')</script>",
    "<img src=x onerror=alert('FYP_XSS_2')>",
    "\"><script>alert('FYP_XSS_3')</script>",
    "'><svg onload=alert('FYP_XSS_4')>",
    "<body onload=alert('FYP_XSS_5')>",
    "javascript:alert('FYP_XSS_6')",
]

FALLBACK_FIELDS = [
    "param1",
    "param2",
    "field1",
    "field2",
    "q",
    "query",
    "search",
    "field",
    "name",
    "input",
    "message",
    "comment",
    "text",
    "username",
    "email",
    "title",
]

FALLBACK_GET_PARAMS = [
    "q",
    "query",
    "search",
    "name",
    "user",
    "input",
    "message",
    "param1",
]


def apply_session_cookie(session: requests.Session, cookie_val: str) -> str:
    cleaned = (cookie_val or "").strip()
    if not cleaned:
        return ""
    if "JSESSIONID=" not in cleaned.upper() and "=" not in cleaned:
        cleaned = f"JSESSIONID={cleaned}"
    session.headers.update({"Cookie": cleaned})
    return cleaned


def extract_form_inputs(html_text: str) -> list[str]:
    names = []
    for match in re.finditer(r"<(?:input|textarea|select)\b[^>]*>", html_text, flags=re.IGNORECASE):
        tag = match.group(0)
        name_m = re.search(r'\bname\s*=\s*["\']([^"\']+)["\']', tag, flags=re.IGNORECASE)
        id_m = re.search(r'\bid\s*=\s*["\']([^"\']+)["\']', tag, flags=re.IGNORECASE)
        chosen = (name_m.group(1) if name_m else (id_m.group(1) if id_m else "")).strip()
        if chosen and chosen not in names:
            names.append(chosen)
    return names


def extract_links_and_actions(base_url: str, html_text: str) -> list[str]:
    urls = []
    base_parsed = urlparse(base_url)
    for match in re.finditer(
        r'<(?:a|form)\b[^>]*\b(?:href|action)\s*=\s*["\']([^"\']+)["\']',
        html_text,
        flags=re.IGNORECASE,
    ):
        raw_href = (match.group(1) or "").strip()
        if not raw_href or raw_href.startswith(("#", "javascript:", "mailto:")):
            continue
        joined = urljoin(base_url, raw_href)
        p = urlparse(joined)
        if p.scheme in ("http", "https") and p.netloc == base_parsed.netloc:
            clean_url = urlunparse((p.scheme, p.netloc, p.path, "", p.query, ""))
            if clean_url not in urls:
                urls.append(clean_url)
    return urls


def crawl_targets(session: requests.Session, start_url: str, max_pages: int = 10) -> list[tuple[str, list[str]]]:
    visited = set()
    queue = deque([start_url])
    crawled = []

    while queue and len(crawled) < max_pages:
        current = queue.popleft()
        if current in visited:
            continue
        visited.add(current)
        try:
            resp = session.get(current, timeout=8, verify=False)
            body = resp.text or ""
            fields = extract_form_inputs(body)
            crawled.append((current, fields))
            for link in extract_links_and_actions(current, body):
                if link not in visited and len(visited) + len(queue) < max_pages * 3:
                    queue.append(link)
        except requests.RequestException:
            continue

    return crawled or [(start_url, [])]


def build_query_url(target_url: str, param: str, value: str, query_params: dict) -> str:
    parsed = urlparse(target_url)
    updated = {k: list(v) for k, v in query_params.items()}
    base_val = updated[param][0] if updated.get(param) else ""
    updated[param] = [base_val + value]
    return urlunparse(
        (parsed.scheme, parsed.netloc, parsed.path, parsed.params, urlencode(updated, doseq=True), parsed.fragment)
    )


def detect_xss_reflection(body: str, payload: str) -> str | None:
    if not body:
        return None

    unescaped_body = html.unescape(body)
    low = unescaped_body.lower()
    p_low = payload.lower()

    # Check exact unescaped payload reflection first
    if p_low in low:
        return "Payload reflected unescaped in response body"

    # Require an active XSS vector alongside the unique marker to avoid false positives
    marker_match = re.search(r"fyp_xss_\d+", low)
    if marker_match:
        window_start = max(0, marker_match.start() - 40)
        window_end = min(len(low), marker_match.end() + 20)
        ctx = low[window_start:window_end]

        if "<script" in p_low and re.search(r"<\s*script\b", ctx):
            return "Unescaped <script> tag with XSS probe reflected"
        if "onerror=" in p_low and re.search(r"\bonerror\s*=", ctx):
            return "Unescaped onerror handler with XSS probe reflected"
        if "onload=" in p_low and re.search(r"\bonload\s*=", ctx):
            return "Unescaped onload handler with XSS probe reflected"
        if "<svg" in p_low and re.search(r"<\s*svg\b", ctx):
            return "Unescaped <svg> tag with XSS probe reflected"
        if p_low.startswith("javascript:") and re.search(r"javascript\s*:", ctx):
            return "javascript: URI with XSS probe reflected"

    return None


def scan_webgoat_xss(target_url: str, cookie_val: str = "") -> list[dict]:
    findings = []
    session = requests.Session()
    session.headers.update({
        "User-Agent": "FYP-Scanner-WebGoat-XSS/3.2",
        "Accept": "text/html,application/json,*/*",
    })
    applied_cookie = apply_session_cookie(session, cookie_val)

    crawled_pages = crawl_targets(session, target_url, max_pages=10)

    for page_url, discovered_fields in crawled_pages:
        parsed = urlparse(page_url)
        query_params = parse_qs(parsed.query, keep_blank_values=True)

        # 1. Probe existing GET query parameters, or common GET names if none exist
        get_targets = list(query_params.keys())[:8] if query_params else FALLBACK_GET_PARAMS[:6]
        for param in get_targets:
            for payload in XSS_PAYLOADS:
                test_url = build_query_url(page_url, param, payload, query_params)
                try:
                    resp = session.get(test_url, timeout=8, verify=False)
                    reason = detect_xss_reflection(resp.text or "", payload)
                    if reason:
                        findings.append({
                            "type": "Cross-Site Scripting (XSS)",
                            "parameter": f"{param} (GET)",
                            "payload": payload,
                            "url": test_url,
                            "severity": "Medium",
                            "evidence": f"{reason} on {parsed.path}",
                            "request_raw": (
                                f"GET {test_url} HTTP/1.1\n"
                                f"Host: {parsed.netloc}\n"
                                + (f"Cookie: {applied_cookie}\n" if applied_cookie else "")
                            ),
                        })
                        return findings
                except requests.RequestException:
                    continue

        # 2. Combine HTML inputs + common fallback field names for POST probing
        candidate_fields = []
        for f in discovered_fields + FALLBACK_FIELDS:
            if f not in candidate_fields:
                candidate_fields.append(f)
        active_fields = candidate_fields[:16]

        for field in active_fields:
            for payload in XSS_PAYLOADS:
                post_data = {k: ("normal_text" if k != field else payload) for k in active_fields}
                try:
                    resp_post = session.post(
                        page_url,
                        data=post_data,
                        timeout=8,
                        verify=False,
                    )
                    reason = detect_xss_reflection(resp_post.text or "", payload)
                    if reason:
                        findings.append({
                            "type": "Cross-Site Scripting (XSS)",
                            "parameter": f"{field} (POST)",
                            "payload": payload,
                            "url": page_url,
                            "severity": "Medium",
                            "evidence": f"{reason} via POST on {parsed.path}",
                            "request_raw": (
                                f"POST {page_url} HTTP/1.1\n"
                                f"Host: {parsed.netloc}\n"
                                f"Content-Type: application/x-www-form-urlencoded\n"
                                + (f"Cookie: {applied_cookie}\n" if applied_cookie else "")
                                + f"\n{field}={payload}"
                            ),
                        })
                        return findings
                except requests.RequestException:
                    continue

    return findings


if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("[]")
        sys.exit(0)
    cookie_arg = sys.argv[2] if len(sys.argv) > 2 else ""
    try:
        print(json.dumps(scan_webgoat_xss(sys.argv[1], cookie_arg)))
    except Exception as exc:
        print(json.dumps([{"_error": str(exc)}]))
