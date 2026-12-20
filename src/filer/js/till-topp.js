(() => {
  'use strict'

  const button = document.createElement('button')
  button.type = 'button'
  button.className = 'rr-back-to-top'
  button.setAttribute('aria-label', 'Till toppen')
  button.title = 'Till toppen'
  button.innerHTML = '<span aria-hidden="true">↑</span><span>Till toppen</span>'

  document.body.appendChild(button)

  const updateVisibility = () => {
    const shouldShow = window.scrollY > 420
    button.classList.toggle('is-visible', shouldShow)
  }

  button.addEventListener('click', () => {
    window.scrollTo({
      top: 0,
      behavior: 'smooth',
    })
  })

  window.addEventListener('scroll', updateVisibility, { passive: true })
  window.addEventListener('resize', updateVisibility)
  updateVisibility()
})()
