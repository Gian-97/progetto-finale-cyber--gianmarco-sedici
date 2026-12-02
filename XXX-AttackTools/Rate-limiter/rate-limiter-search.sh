
#!/usr/bin/env bash

# Challenge 1 - Rate Limiting
# Test controllato nell'ambiente locale

URL="http://cyber.blog:8000/articles/search?query=phishing"
REQUESTS=20

echo "===================================="
echo " CHALLENGE 1 - RATE LIMIT TEST"
echo "===================================="
echo "Target: $URL"
echo "Richieste: $REQUESTS"
echo ""

for ((i=1; i<=REQUESTS; i++)); do

    printf "Request %02d | " "$i"

    curl --noproxy '*' \
        --resolve cyber.blog:8000:127.0.0.1 \
        --connect-timeout 2 \
        --max-time 5 \
        -sS \
        -o /dev/null \
        -w "HTTP %{http_code} | Time: %{time_total}s\n" \
        "$URL" || break

    sleep 1

done

echo ""
echo "Test completato."
