#!/usr/bin/env bash
# Travelify tema deploy — estonya, avustralya, italya, yunanistan ve turkiyeguide sitelerine pull
# ardından her sitenin docker container'ında WP Fastest Cache flush edilir.
set -e

SITES=("estonya" "avustralya" "italya" "yunanistan" "turkiyeguide")

for site in "${SITES[@]}"; do
    DIR="/root/wordpress/sites/${site}/wp-content/themes/travelify"
    CONTAINER="wordpress-${site}-1"
    WP_PATH="/var/www/${site}"

    echo "▶ ${site} güncelleniyor..."
    # deploy.sh web'den indirilebildiği için sunucudaki çalışma kopyasına alınmaz.
    ssh bmericc@192.168.0.82 "sudo git -C ${DIR} sparse-checkout set --no-cone '/*' '!/deploy.sh'"
    ssh bmericc@192.168.0.82 "sudo git -C ${DIR} pull origin main"
    echo "  ✓ Tema güncellendi"

    # wp-cli'nin CLI ortamında HTTP_HOST tanımsız olduğu için WPFC'nin Cloudflare
    # CDN adımı (cloudflare_get_zone_id -> idn_to_utf8('')) PHP 8'de fatal hata
    # veriyor. Local disk cache zaten bu adımdan ÖNCE temizlendiği için hatayı
    # try/catch ile yutup deploy'un devam etmesini sağlıyoruz.
    CACHE_EVAL='try { wpfc_clear_all_cache(); } catch (\Throwable $e) { fwrite(STDERR, "wpfc cache clear notice: " . $e->getMessage() . PHP_EOL); }'

    echo "  ▶ ${site} WP Fastest Cache temizleniyor (${CONTAINER})..."
    if ssh bmericc@192.168.0.82 "sudo docker exec ${CONTAINER} wp --path=${WP_PATH} eval '${CACHE_EVAL}' --allow-root"; then
        echo "  ✓ Cache temizlendi"
    else
        echo "  ⚠ Cache temizlenemedi (${site}) — container adını/wp-cli kurulumunu kontrol et"
    fi
done

echo ""
echo "✅ Deploy tamamlandı."
