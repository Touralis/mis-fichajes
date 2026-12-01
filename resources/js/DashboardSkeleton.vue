<template>
  <div class="app-shell skeleton-shell" role="status" aria-label="Cargando tu espacio" aria-busy="true">
    <span class="sr-only">Cargando tu espacio…</span>
    <aside class="sidebar" aria-hidden="true">
      <div class="sk brand-placeholder"></div>
      <div class="sk nav-heading"></div>
      <div v-for="item in 5" :key="item" class="nav-placeholder">
        <span class="sk nav-icon"></span><span class="sk nav-text"></span>
      </div>
      <div class="sidebar-bottom profile-placeholder"><span class="sk circle"></span><span class="sk profile-text"></span></div>
    </aside>
    <main class="main" aria-hidden="true">
      <header class="topbar">
        <div class="header-left"><span class="sk mobile-placeholder"></span><span class="sk breadcrumb-placeholder"></span></div>
        <div class="header-right"><span class="sk header-date"></span><span class="sk circle small-circle"></span></div>
      </header>
      <div class="content">
        <div class="heading skeleton-heading">
          <div class="heading-lines"><span class="sk eyebrow-placeholder"></span><span class="sk title-placeholder"></span><span class="sk subtitle-placeholder"></span></div>
          <span class="sk date-placeholder"></span>
        </div>
        <div class="overview">
          <div class="hero-card skeleton-hero">
            <div class="hero-top"><span class="sk hero-eyebrow"></span><span class="sk hero-status"></span></div>
            <span class="sk hero-title"></span><span class="sk hero-description"></span><span class="sk hero-description short"></span>
            <div class="hero-bottom"><span class="sk hero-button"></span><div class="hero-time-placeholder"><span class="sk hero-label"></span><span class="sk hero-number"></span><span class="sk hero-label"></span></div></div>
          </div>
          <div class="side-stats"><div v-for="item in 2" :key="item" class="stat-card skeleton-stat"><span class="sk stat-icon-placeholder"></span><div class="stat-lines"><span class="sk stat-label"></span><span class="sk stat-number"></span><span class="sk stat-caption"></span></div></div></div>
        </div>
        <div class="section-head skeleton-section"><div><span class="sk section-eyebrow"></span><span class="sk section-title"></span><span class="sk section-description"></span></div><span class="sk section-link"></span></div>
        <div class="table-card skeleton-table"><div class="skeleton-row skeleton-table-head"><span v-for="col in 5" :key="col" class="sk table-line"></span></div><div v-for="row in 5" :key="row" class="skeleton-row"><span v-for="col in 5" :key="col" class="sk table-line" :class="{ 'table-badge': col === 5 }"></span></div></div>
        <footer><span class="sk footer-line"></span><span class="sk footer-line"></span></footer>
      </div>
    </main>
  </div>
</template>

<style scoped>
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.sk{display:block;flex:none;border-radius:6px;background:linear-gradient(100deg,#e4ebe8 20%,#f2f6f4 40%,#e4ebe8 60%);background-size:200% 100%;animation:shimmer 1.5s ease-in-out infinite}
@keyframes shimmer{to{background-position:-200% 0}}
.brand-placeholder{width:150px;height:28px}.nav-heading{width:100px;height:9px;margin:58px 12px 13px}.nav-placeholder{display:flex;align-items:center;gap:12px;padding:13px}.nav-icon{width:18px;height:18px}.nav-text{width:105px;height:11px}.profile-placeholder{display:flex;align-items:center;gap:10px;padding:5px}.circle{width:36px;height:36px;border-radius:50%}.profile-text{width:100px;height:22px}.header-left,.header-right{display:flex;align-items:center;gap:16px}.breadcrumb-placeholder{width:135px;height:12px}.header-date{width:150px;height:12px}.small-circle{width:33px;height:33px}.mobile-placeholder{display:none;width:24px;height:24px}
.heading-lines .sk,.skeleton-section .sk{margin-bottom:10px}.eyebrow-placeholder{width:150px;height:10px}.title-placeholder{width:230px;height:34px}.subtitle-placeholder{width:300px;max-width:100%;height:13px;margin-bottom:0!important}.date-placeholder{width:155px;height:36px}.skeleton-hero{background:#e5efec}.skeleton-hero .sk{background-image:linear-gradient(100deg,#cfdfd9 20%,#e9f1ee 40%,#cfdfd9 60%)}.hero-eyebrow{width:145px;height:10px}.hero-status{width:112px;height:31px;border-radius:30px}.hero-title{width:260px;max-width:85%;height:26px;margin:37px 0 12px}.hero-description{width:300px;max-width:90%;height:11px;margin-bottom:8px}.hero-description.short{width:180px}.hero-button{width:190px;height:52px}.hero-time-placeholder{display:grid;gap:6px;border-left:1px solid #c5d8d0;padding-left:28px}.hero-label{width:80px;height:8px}.hero-number{width:95px;height:20px}.skeleton-stat{justify-content:space-between}.stat-icon-placeholder{width:42px;height:42px;border-radius:11px}.stat-lines{width:100%;display:grid;gap:10px}.stat-label{width:85%;height:11px}.stat-number{width:65%;height:26px}.stat-caption{width:90%;height:10px}.section-eyebrow{width:95px;height:10px}.section-title{width:155px;height:19px}.section-description{width:240px;height:12px;margin-bottom:0!important}.section-link{width:75px;height:12px}.skeleton-row{display:grid;grid-template-columns:repeat(5,1fr);align-items:center;gap:20px;padding:17px 22px;border-top:1px solid #e9eeea}.skeleton-table-head{border-top:0;background:#fafbf9}.table-line{width:70px;max-width:100%;height:12px}.skeleton-table-head .table-line{width:55px;height:9px}.table-badge{width:75px;height:24px;border-radius:20px}.footer-line{width:105px;height:10px}
@media(max-width:700px){.mobile-placeholder{display:block}.header-date,.date-placeholder{display:none}.breadcrumb-placeholder{width:115px}.title-placeholder{width:190px;height:29px}.subtitle-placeholder{width:260px}.hero-button{width:150px}.hero-bottom{gap:20px}.hero-time-placeholder{padding-left:20px}.skeleton-row{grid-template-columns:1.2fr 1fr 1fr;gap:12px;padding:17px}.skeleton-row .sk:nth-child(4),.skeleton-row .sk:nth-child(5){display:none}.section-description{width:200px}.section-link{width:60px}}
@media(prefers-reduced-motion:reduce){.sk{animation:none}}
</style>
