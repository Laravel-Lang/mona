---
title: "Sürüm notları"
description: "Laravel-Lang’in sürümleme ve platform uyumluluğu."
---

## Sürümleme ve uyumluluk {#versioning-and-compatibility}

Laravel-Lang, Semantik Sürümleme kurallarını izler. Bir platformla uyumluluğun kaldırılması da dahil olmak üzere geriye dönük uyumluluğu bozan değişiklikler ana sürümlerde yapılır. Resmî paketler aynı sürüm numarasını kullanır. [Semantik Sürümleme](https://semver.org/)

Mona 20.x PHP `^8.3` gerektirir. Composer gereksinimleri Laravel 12 veya 13 ile kuruluma izin verir. Kullandığınız Laravel sürümü daha yeni bir PHP sürümü gerektirebilir. Common, bağımlılıkları aracılığıyla `intl` ve `json` eklentilerini de gerektirir.

Sürüm etiketlerini ve yama notlarını [Mona sürümlerinde](https://github.com/Laravel-Lang/mona/releases) bulabilirsiniz.

## Destek politikası {#support-policy}

Laravel-Lang, her uyumlu Laravel sürümünü Laravel o sürümün bakımını sürdürdüğü sürece destekler. Yalnızca güvenlik düzeltmelerinin yayımlandığı dönem de buna dahildir çünkü bu düzeltmeler Laravel-Lang paketlerini etkileyebilir. **Security Fixes Until** sütunu her sürüm için desteğin sona erdiği tarihi gösterir. [Laravel destek politikası](https://laravel.com/framework/docs/releases#support-policy)

## Paketlerin kullanılabilirliği {#package-availability}

Mona’nın `main` dalına gönderim yapıldığında dışa aktarma iş akışı paket depolarındaki `main` dallarını günceller. Bir Mona sürümü yayımlandığında sürüm etiketi paket depolarına aktarılır.

`20.x` sürümünü kurmadan veya bu sürüme yükseltmeden önce gereken Composer paketi sürümünün Packagist’te bulunduğunu doğrulayın. Mona sürümü ve karşılık gelen Composer paketleri farklı zamanlarda yayımlanabilir. [Paket dışa aktarma çalıştırmaları](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
