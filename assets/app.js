/* منطق التفاعل: كل صفحة تستدعي الدالة الخاصة بها من INIT حسب data-page في وسم body */
/* ---------- تهيئة كل صفحة ---------- */
const $ = (selector, scope = document) => scope.querySelector(selector);
const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
let raf = 0;
const INIT = {
  home() {
    count();
    scene();
  },
  about() {
    count();
  },
  courses() {
    const categories = [...new Set(C.map((course) => course.c))].sort();
    $("#cat").replaceChildren(new Option("كل التصنيفات", ""));
    categories.forEach((category) => $("#cat").add(new Option(category, category)));
    const selectedCategory = document.body.dataset.category || "";
    if (categories.includes(selectedCategory)) $("#cat").value = selectedCategory;
    const f = () => {
      const q = $("#q").value.trim(),
        k = $("#cat").value;
      $("#list").innerHTML =
        C.filter((c) => c.t.includes(q) && (!k || c.c == k))
          .map(card)
          .join("") || "<p>لا توجد نتائج. جرّب كلمة أخرى.</p>";
    };
    $("#q").oninput = f;
    $("#cat").onchange = f;
    f();
  },
  pricing() {
    const b = $("#yr");
    b.onclick = () => {
      S.yearly = !S.yearly;
      $$("[data-p]").forEach(
        (e) => (e.textContent = Math.round(e.dataset.p * (S.yearly ? 0.8 : 1))),
      );
      $$("[data-period]").forEach(
        (e) => (e.textContent = S.yearly ? " / شهر عند الدفع سنويًا" : " / شهر"),
      );
      b.textContent = S.yearly ? "عرض الشهري" : "وفّر ٢٠٪ مع الاشتراك السنوي";
    };
  },
  dashboard() {
    setTimeout(
      () =>
        $$("#bars b").forEach(
          (b) => (b.style.height = b.dataset.v * 20 + "px"),
        ),
      50,
    );
  },
  quiz() {
    return;
  },
  messages() {
    const loadMessages = () =>
      fetch("chat_messages.php", { credentials: "same-origin", cache: "no-store" })
        .then(async (response) => {
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || "تعذر تحميل الرسائل.");
          $("#chat").replaceChildren();
          result.messages.forEach((message) =>
            add(message.message, message.sender_role === "student"),
          );
        });
    const form = $("#cf");
    form.onsubmit = async (e) => {
      e.preventDefault();
      const v = $("#ci").value.trim();
      if (!v) return;
      const button = form.querySelector("button");
      button.disabled = true;
      try {
        const response = await fetch("chat_messages.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: new URLSearchParams({
            csrf_token: heartbeatToken.value,
            message: v,
          }),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || "تعذر إرسال الرسالة.");
        $("#ci").value = "";
        await loadMessages();
      } catch (error) {
        console.error(error);
        toast(error.message || "تعذر إرسال الرسالة.");
      } finally {
        button.disabled = false;
      }
    };
    loadMessages().catch((error) => {
      console.error(error);
      toast(error.message || "تعذر تحميل الرسائل.");
    });
    window.setInterval(() => loadMessages().catch((error) => console.error(error)), 5000);
  },
};
const add = (t, me) => {
  const d = document.createElement("div");
  d.className = "msg" + (me ? " me" : "");
  d.textContent = t;
  $("#chat").append(d);
  $("#chat").scrollTop = 1e5;
};
const qz = () => {
  const b = $("#qb"),
    q = Q[S.qi];
  if (!q) {
    b.innerHTML = `<h2>نتيجتك: ${S.sc} من ${Q.length}</h2><a class="btn g" href="certificates.php">شهاداتي</a> <a class="btn o" href="quiz.php">أعد المحاولة</a>`;
    return;
  }
  b.innerHTML = `<p>السؤال ${S.qi + 1} من ${Q.length}</p><h3>${q.q}</h3>${q.o.map((o, i) => `<button class="opt" data-qa="${i}">${o}</button>`).join("")}`;
};
function count() {
  $$("[data-n]").forEach((e) => {
    const n = +e.dataset.n;
    let v = 0;
    const s = Math.ceil(n / 50);
    const t = setInterval(() => {
      v = Math.min(n, v + s);
      e.textContent = v.toLocaleString("ar-EG");
      if (v >= n) clearInterval(t);
    }, 25);
  });
}
/* ---------- مشهد ثلاثي الأبعاد (Three.js) ---------- */
function scene() {
  const cv = $("#cv");
  if (!cv || typeof THREE === "undefined") {
    if (cv)
      cv.outerHTML =
        '<div class="scene"><div class="cube"><div>١</div><div>٢</div><div>٣</div><div>٤</div><div>٥</div><div>٦</div></div></div>';
    return;
  }
  const w = cv.clientWidth,
    h = cv.clientHeight,
    r = new THREE.WebGLRenderer({ canvas: cv, antialias: true, alpha: true });
  r.setSize(w, h, false);
  r.setPixelRatio(Math.min(devicePixelRatio, 2));
  const sc = new THREE.Scene(),
    cam = new THREE.PerspectiveCamera(45, w / h, 0.1, 100);
  cam.position.z = 7;
  sc.add(new THREE.AmbientLight(0x8899ff, 0.6));
  const pl = new THREE.PointLight(0xffc857, 1.6, 40);
  pl.position.set(4, 4, 6);
  sc.add(pl);
  const pl2 = new THREE.PointLight(0x7b8cff, 1.4, 40);
  pl2.position.set(-5, -3, 4);
  sc.add(pl2);
  const g = new THREE.Group();
  sc.add(g);
  const core = new THREE.Mesh(
    new THREE.IcosahedronGeometry(1.5, 1),
    new THREE.MeshStandardMaterial({
      color: 0x7b8cff,
      metalness: 0.7,
      roughness: 0.25,
      flatShading: true,
    }),
  );
  g.add(core);
  g.add(
    new THREE.Mesh(
      new THREE.IcosahedronGeometry(1.9, 1),
      new THREE.MeshBasicMaterial({
        color: 0xffffff,
        wireframe: true,
        transparent: true,
        opacity: 0.15,
      }),
    ),
  );
  const orb = [];
  [0xffc857, 0x4ade9a, 0xff6b81, 0xffffff].forEach((c, i) => {
    const m = new THREE.Mesh(
      new THREE.SphereGeometry(0.28, 32, 32),
      new THREE.MeshStandardMaterial({
        color: c,
        metalness: 0.4,
        roughness: 0.3,
      }),
    );
    m.userData = { a: i * 1.6, s: 0.5 + i * 0.15, d: 2.6 + i * 0.35 };
    g.add(m);
    orb.push(m);
  });
  let mx = 0,
    my = 0;
  cv.onpointermove = (e) => {
    const b = cv.getBoundingClientRect();
    mx = (e.clientX - b.left) / b.width - 0.5;
    my = (e.clientY - b.top) / b.height - 0.5;
  };
  const still = matchMedia("(prefers-reduced-motion:reduce)").matches;
  const loop = (t) => {
    t *= 0.001;
    core.rotation.y = t * 0.3;
    core.rotation.x = t * 0.2;
    g.rotation.y += (mx * 1.2 - g.rotation.y) * 0.05;
    g.rotation.x += (my * 0.8 - g.rotation.x) * 0.05;
    orb.forEach((m) => {
      const u = m.userData,
        a = u.a + t * u.s;
      m.position.set(
        Math.cos(a) * u.d,
        Math.sin(a * 1.3) * 0.9,
        Math.sin(a) * u.d,
      );
    });
    r.render(sc, cam);
    if (!still) raf = requestAnimationFrame(loop);
  };
  loop(0);
}

const page = document.body.dataset.page,
  qid = new URLSearchParams(location.search).get("id") || 1;
let done = Array.isArray(window.LESSON_PROGRESS) ? window.LESSON_PROGRESS : [];
const paintLesson = () => {
  $$(".lesson-complete").forEach((button) => {
    const i = +button.dataset.complete;
    button.textContent = done.includes(i) ? "إلغاء الإكمال" : "إكمال الدرس";
    const openLink = button.previousElementSibling;
    if (openLink) openLink.classList.toggle("ok", done.includes(i));
  });
  $("#pb").style.width = (done.length / L.length) * 100 + "%";
  $("#lt").textContent =
    typeof window.ACTIVE_LESSON_TITLE === "string"
      ? window.ACTIVE_LESSON_TITLE
      : "الدرس " + Math.min(done.length + 1, L.length);
};
const renderCart = () => {
  const it = S.cart.map((i) => C.find((c) => c.id == i)).filter(Boolean);
  $("#cartbox").innerHTML = it.length
    ? `<div class="box"><table>${it.map((c) => `<tr><td>${html(c.t)}</td><td>$${c.p}</td><td><button class="btn o" data-rm="${c.id}">حذف</button></td></tr>`).join("")}</table><p class="stat">$${it.reduce((a, c) => a + c.p, 0)}</p><a class="btn g" href="checkout.php">متابعة التسجيل</a></div>`
    : '<p>العربة فارغة. <a href="courses.php"><u>تصفّح الدورات</u></a></p>';
};
const markNav = () => {
  const f = location.pathname.split("/").pop() || "index.php";
  $$("#nav a").forEach((a) => {
    a.classList.toggle("on", a.getAttribute("href") == f);
    if (a.getAttribute("href") == "cart.php")
      a.textContent = "العربة" + (S.cart.length ? ` (${S.cart.length})` : "");
  });
};
const view = () => {
  $("#view").innerHTML = V[page](qid);
};
Object.assign(INIT, {
  lesson: paintLesson,
  cart: renderCart,
  course: view,
  instructor: view,
  post: view,
});
document.addEventListener("click", (e) => {
  const t = e.target.closest("[data-add],[data-rm],[data-complete],[data-qa]");
  if (!t) return;
  const d = t.dataset;
  if (d.add !== undefined || d.rm !== undefined) {
    const action = d.add !== undefined ? "add" : "remove";
    const courseId = d.add !== undefined ? d.add : d.rm;
    t.disabled = true;
    fetch("cart_action.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({
        csrf_token: heartbeatToken.value,
        action,
        course_id: courseId,
      }),
    })
      .then(async (response) => {
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || "تعذر تحديث العربة.");
        S.cart = result.cart.map(Number);
        if (page === "cart") renderCart();
        markNav();
        toast(action === "add" ? "تمت إضافة الدورة إلى العربة" : "تم حذف الدورة من العربة");
      })
      .catch((error) => {
        console.error(error);
        toast(error.message || "تعذر تحديث العربة.");
      })
      .finally(() => {
        t.disabled = false;
      });
  }
  if (d.complete !== undefined) {
    const i = +d.complete;
    t.disabled = true;
    fetch("lesson_progress.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({
        csrf_token: heartbeatToken.value,
        course_id: document.body.dataset.courseId,
        lesson_id: String(i + 1),
        completed: done.includes(i) ? "0" : "1",
      }),
    })
      .then((response) => {
        if (!response.ok) throw new Error("تعذر حفظ تقدم الدرس.");
        done = done.includes(i) ? done.filter((lesson) => lesson !== i) : [...done, i];
        paintLesson();
        toast("تم تحديث تقدمك");
      })
      .catch((error) => {
        console.error(error);
        toast("تعذر حفظ تقدمك. حاول مرة أخرى.");
      })
      .finally(() => {
        t.disabled = false;
      });
  }
  if (d.qa !== undefined) {
    const q = Q[S.qi],
      ok = +d.qa == q.a;
    $$(".opt").forEach((b, i) => {
      b.disabled = true;
      b.classList.add(i == q.a ? "ok" : i == +d.qa ? "no" : "x");
    });
    if (ok) S.sc++;
    setTimeout(() => {
      S.qi++;
      qz();
    }, 900);
  }
});
document.addEventListener("pointermove", (e) => {
  const t = e.target.closest(".tilt");
  if (!t) return;
  const b = t.getBoundingClientRect(),
    x = (e.clientX - b.left) / b.width - 0.5,
    y = (e.clientY - b.top) / b.height - 0.5;
  t.style.transform = `perspective(700px) rotateY(${x * 14}deg) rotateX(${-y * 14}deg) scale(1.02)`;
});
document.addEventListener("pointerout", (e) => {
  const t = e.target.closest(".tilt");
  if (t && !t.contains(e.relatedTarget)) t.style.transform = "";
});
markNav();
if (INIT[page]) INIT[page]();
const heartbeatToken = $('form[action="logout.php"] [name="csrf_token"]');
if (heartbeatToken) {
  fetch("cart_action.php", { credentials: "same-origin", cache: "no-store" })
    .then(async (response) => {
      const result = await response.json();
      if (!response.ok) throw new Error(result.error || "تعذر تحميل العربة.");
      S.cart = result.cart.map(Number);
      if (page === "cart") renderCart();
      markNav();
    })
    .catch((error) => {
      console.error(error);
      toast(error.message || "تعذر تحميل العربة.");
    });
  const sendHeartbeat = () => {
    fetch("heartbeat.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({ csrf_token: heartbeatToken.value }),
      keepalive: true,
    }).then((response) => {
      if (!response.ok) throw new Error("تعذر تحديث حالة الاتصال.");
    }).catch((error) => console.error(error));
  };
  window.setInterval(sendHeartbeat, 60000);
}
