from flask import Flask, request, jsonify
from scanners.sqli import run_builtin_sqlmap
from ai_analyzer import analyze_with_llama

app = Flask(__name__)

@app.route('/scan', methods=['POST'])
def scan_sqli():
    data = request.get_json()
    if not data or 'url' not in data:
        return jsonify({"success": False, "error": "Target URL is required!"}), 400

    target_url = data['url']
    print(f"Received SQLi Scan Target: {target_url}")

    # Execute SQLi scan from the dedicated module
    raw_scan_results = run_builtin_sqlmap(target_url)
    
    # Send results to Llama AI for explanation
    ai_explanation = analyze_with_llama(raw_scan_results)
    
    return jsonify({
        "success": True,
        "raw_output": raw_scan_results,
        "ai_explanation": ai_explanation
    })

if __name__ == '__main__':
    app.run(host='127.0.0.1', port=5000, debug=True)
