# coding: utf-8
import os

js_path = r'c:\xampp\htdocs\medi-pos\public\assets\js\script.js'

# Read file with multiple possible encodings
encodings = ['utf-8', 'utf-16', 'utf-16-le', 'latin-1']
content = None
for enc in encodings:
    try:
        with open(js_path, 'r', encoding=enc) as f:
            content = f.read()
            print(f"Successfully read with encoding: {enc}")
            break
    except Exception as e:
        continue

if content:
    # Find checkout
    idx = content.find('function checkout')
    if idx == -1:
        idx = content.find('checkout')
    
    if idx != -1:
        print(f"Found 'checkout' at index {idx}")
        # Print 500 characters around it
        start = max(0, idx - 100)
        end = min(len(content), idx + 1000)
        print("--- CONTENT ---")
        print(content[start:end])
    else:
        print("'checkout' not found")
else:
    print("Could not read file")
