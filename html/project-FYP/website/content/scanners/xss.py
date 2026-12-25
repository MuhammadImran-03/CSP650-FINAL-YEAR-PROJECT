import sys
import json
import requests
import urllib3
from urllib.parse import urlparse, parse_qs, urlencode, urlunparse

urllib3.disable_warnings(urllib3.exceptions.InsecureRequestWarning)


def run_builtin_xss(target_url: str) -> list[dict]:
    vulnerabilities = []
    payloads = [
        "<script>alert(1)</script>",
        "<img src=x onerror=alert(1)>",
        "\"><script>alert(1)</script>",
    ]

    parsed = urlparse(target_url)
    query_params = parse_qs(parsed.query, keep_blank_values=True)

    # 1. Test GET parameters if present, or append ?q=
    if not query_params:
        test_url = target_url + ("?" if "?" not in target_url else "&") + "q="
        parsed = urlparse(test_url)
        query_params = parse_qs(parsed.query, keep_blank_values=True)

    for param in query_params:
        for payload in payloads:
            test_params = {k: list(v) for k, v in query_params.items()}
            test_params[param] = [payload]
            new_query = urlencode(test_params, doseq=True)
            test_url = urlunparse(
                (parsed.scheme, parsed.netloc, parsed.path, parsed.params, new_query, parsed.fragment)
            )

            try:
                res = requests.get(test_url, timeout=5, verify=False)
                if payload in res.text:
                    vulnerabilities.append({
                        "type": "Cross-Site Scripting (XSS)",
                        "parameter": f"{param} (GET)",
                        "payload": payload,
                        "url": test_url,
                        "severity": "Medium",
                        "evidence": "Payload string reflected verbatim in GET response body (verify browser execution context).",
                        "request_raw": f"GET {test_url} HTTP/1.1\nHost: {parsed.netloc}",
                    })
                    return vulnerabilities
            except Exception:
                pass

    # 2. Test POST form fields (e.g. if a form reflects submitted input in the response)
    post_fields = ["username", "user", "query", "search", "q"]
    for field in post_fields:
        for payload in payloads:
            try:
                res = requests.post(
                    target_url,
                    data={field: payload, "password": "test"},
                    timeout=5,
                    verify=False,
                )
                if payload in res.text:
                    vulnerabilities.append({
                        "type": "Cross-Site Scripting (XSS)",
                        "parameter": f"{field} (POST)",
                        "payload": payload,
                        "url": target_url,
                        "severity": "Medium",
                        "evidence": "Payload string reflected verbatim in POST response body (verify browser execution context).",
                        "request_raw": f"POST {target_url} HTTP/1.1\nHost: {parsed.netloc}\nBody: {field}={payload}",
                    })
                    return vulnerabilities
            except Exception:
                pass

    return vulnerabilities


if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("[]")
        sys.exit(0)
    try:
        print(json.dumps(run_builtin_xss(sys.argv[1])))
    except Exception:
        print("[]")
