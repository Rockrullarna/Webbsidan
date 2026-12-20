(() => {
  'use strict'

  const productionPersonImageUrl = (src) => {
    src = src.replace('https://rockrullarna.se/beta', 'https://rockrullarna.se')
    src = src.replace('/beta/filer/bilder/webb/personer/', '/filer/bilder/webb/personer/')

    const marker = '/filer/bilder/webb/personer/'
    const markerIndex = src.indexOf(marker)

    if (markerIndex === -1) {
      return src
    }

    return 'https://rockrullarna.se' + src.substring(markerIndex)
  }

  const normalizePersonImageUrls = () => {
    document.querySelectorAll('img').forEach((image) => {
      const src = image.getAttribute('src') || ''
      const normalizedSrc = productionPersonImageUrl(src)

      if (normalizedSrc !== src) {
        image.setAttribute('src', normalizedSrc)
      }
    })
  }

  window.addEventListener('DOMContentLoaded', normalizePersonImageUrls)

  new MutationObserver(normalizePersonImageUrls).observe(document.documentElement, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['src'],
  })

  normalizePersonImageUrls()
})()
