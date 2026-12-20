(() => {
    const key='proyecto-ips-theme';
    const root=document.documentElement;
    const english=root.lang==='en';
    function saved(){try{return localStorage.getItem(key);}catch{return null;}}
    function apply(value){
        const mode=value==='light'?'light':'dark';
        root.dataset.theme=mode;
        for(const button of document.querySelectorAll('[data-theme-toggle]')){
            const light=mode==='light';
            const label=english?(light?'Dark mode':'Light mode'):(light?'Modo oscuro':'Modo claro');
            button.setAttribute('aria-pressed',String(light));
            button.setAttribute('aria-label',label);
            button.querySelector('[data-theme-icon]').textContent=light?'☾':'☀';
            button.querySelector('[data-theme-label]').textContent=label;
        }
    }
    apply(saved());
    document.addEventListener('click',event=>{
        if(!event.target.closest('[data-theme-toggle]'))return;
        const next=root.dataset.theme==='light'?'dark':'light';
        try{localStorage.setItem(key,next);}catch{}
        apply(next);
    });
})();
