<template>
  <div class="star-bg">
    <div class="stars"></div>
    <div class="stars2"></div>
    <div class="stars3"></div>
    <div class="shooting-stars">
      <div class="shooting-star"></div>
      <div class="shooting-star"></div>
      <div class="shooting-star"></div>
      <div class="shooting-star"></div>
      <div class="shooting-star"></div>
    </div>
  </div>
</template>

<style scoped>
.star-bg { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
.stars, .stars2, .stars3 { position: absolute; inset: 0; }
.stars { background: transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='400'%3E%3Ccircle cx='50' cy='50' r='1' fill='white'/%3E%3Ccircle cx='150' cy='80' r='0.8' fill='white'/%3E%3Ccircle cx='250' cy='30' r='1.2' fill='white'/%3E%3Ccircle cx='350' cy='120' r='0.6' fill='white'/%3E%3Ccircle cx='100' cy='180' r='1' fill='white'/%3E%3Ccircle cx='200' cy='150' r='0.7' fill='white'/%3E%3Ccircle cx='300' cy='200' r='1.1' fill='white'/%3E%3Ccircle cx='80' cy='280' r='0.9' fill='white'/%3E%3Ccircle cx='180' cy='320' r='1' fill='white'/%3E%3Ccircle cx='280' cy='280' r='0.8' fill='white'/%3E%3Ccircle cx='380' cy='350' r='1.2' fill='white'/%3E%3Ccircle cx='30' cy='380' r='0.7' fill='white'/%3E%3Ccircle cx='130' cy='400' r='1' fill='white'/%3E%3Ccircle cx='230' cy='380' r='0.9' fill='white'/%3E%3Ccircle cx='330' cy='400' r='0.6' fill='white'/%3E%3C/svg%3E") repeat; animation: twinkle 3s ease-in-out infinite; }
.stars2 { background: transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='500' height='500'%3E%3Ccircle cx='80' cy='100' r='0.6' fill='rgba(255,255,255,0.8)'/%3E%3Ccircle cx='200' cy='60' r='0.8' fill='rgba(255,255,255,0.7)'/%3E%3Ccircle cx='320' cy='140' r='0.5' fill='rgba(255,255,255,0.9)'/%3E%3Ccircle cx='450' cy='80' r='0.7' fill='rgba(255,255,255,0.6)'/%3E%3Ccircle cx='120' cy='250' r='0.9' fill='rgba(255,255,255,0.8)'/%3E%3Ccircle cx='280' cy='300' r='0.6' fill='rgba(255,255,255,0.7)'/%3E%3Ccircle cx='400' cy='220' r='0.8' fill='rgba(255,255,255,0.9)'/%3E%3Ccircle cx='60' cy='400' r='0.7' fill='rgba(255,255,255,0.6)'/%3E%3Ccircle cx='180' cy='450' r='0.5' fill='rgba(255,255,255,0.8)'/%3E%3Ccircle cx='350' cy='380' r='0.9' fill='rgba(255,255,255,0.7)'/%3E%3Ccircle cx='480' cy='450' r='0.6' fill='rgba(255,255,255,0.9)'/%3E%3C/svg%3E") repeat; animation: twinkle 4s ease-in-out infinite 1s; }
.stars3 { background: transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='600'%3E%3Ccircle cx='100' cy='150' r='0.4' fill='rgba(200,220,255,0.6)'/%3E%3Ccircle cx='250' cy='100' r='0.5' fill='rgba(200,220,255,0.5)'/%3E%3Ccircle cx='400' cy='200' r='0.3' fill='rgba(200,220,255,0.7)'/%3E%3Ccircle cx='550' cy='120' r='0.4' fill='rgba(200,220,255,0.6)'/%3E%3Ccircle cx='150' cy='350' r='0.5' fill='rgba(200,220,255,0.5)'/%3E%3Ccircle cx='300' cy='400' r='0.4' fill='rgba(200,220,255,0.7)'/%3E%3Ccircle cx='500' cy='320' r='0.3' fill='rgba(200,220,255,0.6)'/%3E%3Ccircle cx='80' cy='500' r='0.5' fill='rgba(200,220,255,0.5)'/%3E%3Ccircle cx='220' cy='550' r='0.4' fill='rgba(200,220,255,0.7)'/%3E%3Ccircle cx='450' cy='480' r='0.3' fill='rgba(200,220,255,0.6)'/%3E%3C/svg%3E") repeat; animation: twinkle 5s ease-in-out infinite 2s; }
@keyframes twinkle { 0%, 100% { opacity: 0.8; } 50% { opacity: 1; } }
.shooting-stars { position: absolute; inset: 0; overflow: hidden; }
.shooting-star { position: absolute; width: 100px; height: 2px; background: linear-gradient(90deg, rgba(255,255,255,0.8), transparent); border-radius: 50%; opacity: 0; transform: rotate(-45deg); }
.shooting-star::before { content: ''; position: absolute; width: 6px; height: 6px; background: #fff; border-radius: 50%; left: 0; top: -2px; box-shadow: 0 0 10px 2px rgba(255,255,255,0.6); }
.shooting-star:nth-child(1) { top: 10%; left: 80%; animation: shoot 3s ease-in-out infinite; }
.shooting-star:nth-child(2) { top: 25%; left: 60%; animation: shoot 4s ease-in-out infinite 1.5s; }
.shooting-star:nth-child(3) { top: 5%; left: 40%; animation: shoot 3.5s ease-in-out infinite 3s; }
.shooting-star:nth-child(4) { top: 35%; left: 90%; animation: shoot 4.5s ease-in-out infinite 2s; }
.shooting-star:nth-child(5) { top: 15%; left: 20%; animation: shoot 3s ease-in-out infinite 4s; }
@keyframes shoot { 0% { opacity: 0; transform: rotate(-45deg) translateX(0); } 5% { opacity: 1; } 20% { opacity: 0; transform: rotate(-45deg) translateX(-300px); } 100% { opacity: 0; transform: rotate(-45deg) translateX(-300px); } }
</style>
