const navigation = Array.from(document.querySelectorAll('.navigation-bar .nav-link, #nav-home'), link => ({
  link,
  section: document.querySelector(link.hash || '#start-page')
}));

const header = document.querySelector('header.header-fixed');
const startPage = document.querySelector('#start-page');
const intro = startPage.querySelector('.row');

// Measure before the initial fragment jump and whenever the menu or intro rewraps.
function updateLayoutHeights() {
  const navbarHeight = header.offsetHeight;
  const introHeight = intro.getBoundingClientRect().height;
  document.documentElement.style.setProperty('--navbar-height', `${navbarHeight}px`);
  startPage.style.setProperty('--intro-height', `${introHeight}px`);
}
updateLayoutHeights();
const layoutObserver = new ResizeObserver(updateLayoutHeights);
layoutObserver.observe(header);
layoutObserver.observe(intro);

// Add shadow to navbar after scrolling
window.addEventListener('scroll', function() {
  if (window.scrollY > 0) {
    header.classList.add('nav-shadow');
  } 
  else {
    header.classList.remove('nav-shadow');
  }
}, false);

// Update active (highlighted) section in navbar when scrolling
let wasNavClicked = false;
window.addEventListener('scroll', function() {
  // Skip if the user has clicked on the navbar so we do not update multiple times
  if (wasNavClicked) {
    return;
  }

  for (const {link, section} of navigation) {
    const top = section.offsetTop;
    link.classList.toggle('active', window.scrollY >= top && window.scrollY < top + section.offsetHeight);
  }
}, false);

var timer = null;
window.addEventListener('scroll', function() {
  if(timer !== null) {
    clearTimeout(timer);        
  }
  timer = setTimeout(function() {
    // Reset wasNavClicked
    wasNavClicked = false;
  }, 150);
}, false);

for (const {link} of navigation) {
  link.addEventListener('click', () => {
    wasNavClicked = true;
    for (const item of navigation) {
      item.link.classList.toggle('active', item.link === link);
    }
  });
}

// Set project cards as active when in the middle of the screen
document.addEventListener('DOMContentLoaded', function() {
  // Only enable card activation effect on mobile (max-width 768px)
  if (window.matchMedia('(max-width: 768px)').matches) {
    const cards = document.querySelectorAll('.card');
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.intersectionRatio >= 0.5) {
          entry.target.classList.add('active');
        } else {
          entry.target.classList.remove('active');
        }
      });
    }, {
      threshold: [0.5],
      rootMargin: "0px 0px -25% 0px"
    });

    cards.forEach(card => observer.observe(card));
  }
});

// Adjust font size of h3 elements in cards to fit the content within the card
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.fallback-alt').forEach(fallback => {
    adjustFontSize(fallback);
  });
});

function adjustFontSize(text) {
  // Unhide the text to measure the width
  text.classList.remove('hidden');

  // Minimum font size in px
  const minFontSize = 12;
  // Get the computed style initially
  const computedStyle = window.getComputedStyle(text);
  const maxFontSize = parseFloat(computedStyle.fontSize) || 20;

  let low = minFontSize;
  let high = maxFontSize;
  let best = minFontSize;

  while(low <= high) {
    let mid = Math.floor((low + high) / 2);
    text.style.fontSize = mid + 'px';

    // Measure text width after forcing a reflow
    let currentWidth = text.scrollWidth;
    let containerWidth = text.offsetWidth;

    if(currentWidth <= containerWidth) {
      best = mid;
      low = mid + 1;
    } else {
      high = mid - 1;
    }
  }

  // Final font size
  text.style.fontSize = best + 'px';
  // Hide the text again
  text.classList.add('hidden');
}
