/* البيانات والدوال المشتركة: عدّل الدورات والمدرسين والمقالات من هنا */
/* ---------- البيانات ---------- */
const defaultCourses = [
  {
    id: 1,
    t: "أساسيات البرمجة بلغة Python",
    c: "برمجة",
    i: 1,
    p: 49,
    l: "مبتدئ",
    h: 18,
    r: 4.8,
    k: 250,
  },
  {
    id: 2,
    t: "تصميم واجهات المستخدم",
    c: "تصميم",
    i: 2,
    p: 59,
    l: "متوسط",
    h: 22,
    r: 4.7,
    k: 330,
  },
  {
    id: 3,
    t: "تحليل البيانات بـ Pandas",
    c: "بيانات",
    i: 3,
    p: 69,
    l: "متوسط",
    h: 26,
    r: 4.9,
    k: 170,
  },
  {
    id: 4,
    t: "الذكاء الاصطناعي من الصفر",
    c: "ذكاء اصطناعي",
    i: 3,
    p: 89,
    l: "متقدم",
    h: 34,
    r: 4.8,
    k: 290,
  },
  {
    id: 5,
    t: "اللغة الإنجليزية للأعمال",
    c: "لغات",
    i: 4,
    p: 39,
    l: "مبتدئ",
    h: 14,
    r: 4.6,
    k: 30,
  },
  {
    id: 6,
    t: "التسويق الرقمي",
    c: "أعمال",
    i: 4,
    p: 45,
    l: "مبتدئ",
    h: 16,
    r: 4.5,
    k: 200,
  },
  {
    id: 7,
    t: "تطوير تطبيقات الويب",
    c: "برمجة",
    i: 1,
    p: 79,
    l: "متوسط",
    h: 40,
    r: 4.9,
    k: 140,
  },
  {
    id: 8,
    t: "أساسيات الرسم ثلاثي الأبعاد",
    c: "تصميم",
    i: 2,
    p: 65,
    l: "متقدم",
    h: 28,
    r: 4.7,
    k: 60,
  },
];
const defaultInstructors = [
  { n: "د. سلمى حداد", r: "مهندسة برمجيات" },
  { n: "كريم الفاسي", r: "مصمم منتجات" },
  { n: "د. ياسر منصور", r: "عالم بيانات" },
  { n: "ليلى عبد الله", r: "مدربة لغات وأعمال" },
];
const L = [
  "مقدمة ونظرة عامة",
  "إعداد بيئة العمل",
  "المفاهيم الأساسية",
  "تطبيق عملي",
  "مشروع مصغّر",
  "مراجعة نهائية",
];
const Q = [
  {
    q: "ما نوع البيانات الذي يمثل نصًا في Python؟",
    o: ["int", "str", "bool"],
    a: 1,
  },
  { q: "أي رمز يُستخدم لكتابة تعليق؟", o: ["//", "#", "--"], a: 1 },
  { q: "ما ناتج len([1,2,3])؟", o: ["2", "3", "4"], a: 1 },
];
const defaultArticles = [
  {
    t: "كيف تذاكر بذكاء؟",
    d: "تقنيات مثبتة للتركيز والاستيعاب.",
    b: "ابدأ بتقسيم المادة إلى أجزاء قصيرة، راجعها بعد التعلم مباشرة، واستخدم الاسترجاع النشط بدل إعادة القراءة فقط. خصص فترات هادئة لمدة 25 إلى 40 دقيقة، ثم خذ استراحة قصيرة، وراجع ما تعلمته بعد يوم وبعد أسبوع.",
  },
  {
    t: "مستقبل التعلم عن بُعد",
    d: "أين تتجه التعليم الرقمي في السنوات القادمة.",
    b: "يتجه التعلم عن بُعد إلى مسارات شخصية وتمارين تفاعلية ومشاريع عملية. يسمح التقدم الذاتي للمتعلمين بالعودة إلى الدروس ومتابعة تقدمهم، بينما تساعد المحادثة والمراجعات والاختبارات القصيرة على رفع جودة الاستيعاب.",
  },
  {
    t: "من أين تبدأ في البرمجة؟",
    d: "خطة بسيطة للمبتدئين خلال ٩٠ يومًا.",
    b: "خلال الشهر الأول تعلم أساسيات المتغيرات وأنواع البيانات والجمل الشرطية والحلقات. في الشهر الثاني أنشئ برامج صغيرة وادرس الدوال والقوائم والملفات. في الشهر الثالث اعمل مشروعًا كاملًا صغيرًا وراجعه، ثم تعلم Git وشارك عملك في معرض بسيط.",
  },
];
const C = window.NASAQ_CATALOG?.courses || defaultCourses;
const I = window.NASAQ_CATALOG?.instructors || defaultInstructors;
const P = window.NASAQ_CATALOG?.articles || defaultArticles;
const html = (value) =>
  String(value).replace(/[&<>"']/g, (character) =>
    ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;",
    })[character],
  );
const instructorFor = (id) =>
  I.find((instructor) => instructor.id == id) || I[(id || 1) - 1] || I[0];
let S = {
  cart: Array.isArray(window.NASAQ_CART_IDS)
    ? window.NASAQ_CART_IDS.map(Number)
    : [],
  done: [],
  qi: 0,
  sc: 0,
  yearly: false,
};
/* ---------- أدوات ---------- */
const toast = (m) => {
  const t = $("#toast");
  t.textContent = m;
  t.classList.add("on");
  clearTimeout(toast.i);
  toast.i = setTimeout(() => t.classList.remove("on"), 2200);
};
const art = (c) => `<div class="art" style="--h:${c.k}"><i></i><i></i></div>`;
const card = (c) =>
  `<a class="card tilt" href="course.php?id=${Number(c.id)}">${art(c)}<span class="tag">${html(c.c)}</span><h3>${html(c.t)}</h3><p class="m">${html(instructorFor(c.i).n)} · ${Number(c.h)} ساعة</p><div class="row sp"><b>$${Number(c.p)}</b><span>★ ${Number(c.r)}</span></div></a>`;
const head = (t, s) => `<h2>${t}</h2><p>${s || ""}</p>`;
const V = {
  course: (id) => {
    const c = C.find((x) => x.id == id);
    if (!c) return "<p>الدورة غير موجودة.</p>";
    const embed = videoEmbed(c.video_url);
    const player = embed
      ? embed.endsWith(".mp4")
        ? `<video controls class="course-video" src="${html(embed)}"></video>`
        : `<iframe class="course-video" src="${html(embed)}" title="فيديو الدورة: ${html(c.t)}" allowfullscreen loading="lazy"></iframe>`
      : "";
    return `<div class="two"><div>${art(c)}<h1 style="font-size:2.2rem">${html(c.t)}</h1><p>${html(instructorFor(c.i).n)} · مستوى ${html(c.l)} · ${Number(c.h)} ساعة · ★ ${Number(c.r)}</p>${player}<h3 style="margin:1.4rem 0 .5rem">محتوى الدورة</h3>${L.map((x, i) => `<details><summary>الدرس ${i + 1}: ${x}</summary><p>شرح مفصل مع تمارين وملفات للتحميل.</p></details>`).join("")}</div><aside class="box"><div class="stat">$${Number(c.p)}</div><button class="btn g" data-add="${Number(c.id)}" style="width:100%">أضف إلى العربة</button></aside></div>`;
  },
  instructor: (id) => {
    const x = instructorFor(id || 1);
    return `${head(html(x.n), html(x.r))}<p>خبرة تتجاوز عشر سنوات في التدريس والعمل الميداني.</p><div class="grid">${C.filter(
      (c) => c.i == (id || 1),
    )
      .map(card)
      .join("")}</div>`;
  },
  post: (id) => {
    const x = P.find((article) => article.id == id) || P[0];
    return x
      ? `<article style="max-width:42rem"><h1 style="font-size:2.4rem">${html(x.t)}</h1><p class="m">${html(x.d)}</p><p style="color:var(--t);margin-top:1rem;white-space:pre-wrap">${html(x.b || "نص المقال هنا.")}</p></article>`
      : "<p>المقال غير موجود.</p>";
  },
};
function videoEmbed(url) {
  if (!url) return "";
  try {
    const video = new URL(url);
    if (video.protocol !== "https:") return "";
    if (["youtube.com", "www.youtube.com", "m.youtube.com"].includes(video.hostname)) {
      const id = video.searchParams.get("v") || "";
      return /^[\w-]{11}$/.test(id) ? `https://www.youtube-nocookie.com/embed/${id}` : "";
    }
    if (video.hostname === "youtu.be") {
      const id = video.pathname.replace(/^\/|\/$/g, "");
      return /^[\w-]{11}$/.test(id) ? `https://www.youtube-nocookie.com/embed/${id}` : "";
    }
    if (["vimeo.com", "www.vimeo.com"].includes(video.hostname)) {
      const id = video.pathname.replace(/^\/|\/$/g, "");
      return /^\d+$/.test(id) ? `https://player.vimeo.com/video/${id}` : "";
    }
    return /\.mp4$/i.test(video.pathname) ? url : "";
  } catch (error) {
    return "";
  }
}
