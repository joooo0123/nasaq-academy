const usersTable = document.querySelector("#admin-users tbody");
if (usersTable) {
  const csrf = document.querySelector("#admin-users").dataset.csrf;
  const formatDate = (value) =>
    value ? new Date(value.replace(" ", "T")).toLocaleString("ar-EG") : "لم يسجل الدخول";
  const refreshUsers = async () => {
    const response = await fetch("admin_users.php", {
      credentials: "same-origin",
      cache: "no-store",
    });
    if (!response.ok) throw new Error("تعذر تحديث قائمة الحسابات.");
    const payload = await response.json();
    const users = payload.users;
    for (const [id, value] of Object.entries({
      "admin-user-count": payload.stats.students,
      "admin-course-count": payload.stats.courses,
      "admin-instructor-count": payload.stats.instructors,
      "admin-article-count": payload.stats.articles,
    })) {
      document.getElementById(id).textContent = value;
    }
    const rows = users.map((user) => {
      const row = document.createElement("tr");
      const values = [
        user.full_name,
        user.email,
        user.role === "admin" ? "مدير" : "طالب",
        Number(user.online) === 1 ? "متصل الآن" : formatDate(user.last_login_at),
      ];
      for (const value of values) {
        const cell = document.createElement("td");
        cell.textContent = value;
        row.append(cell);
      }
      const actions = document.createElement("td");
      if (user.role !== "admin") {
        const form = document.createElement("form");
        form.method = "post";
        form.action = "admin.php";
        form.className = "inline-form";
        for (const [name, value] of [
          ["csrf_token", csrf],
          ["action", "delete_user"],
          ["user_id", user.id],
        ]) {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = name;
          input.value = value;
          form.append(input);
        }
        const button = document.createElement("button");
        button.type = "submit";
        button.className = "btn o";
        button.textContent = "حذف";
        form.append(button);
        actions.append(form);
      } else {
        actions.textContent = "—";
      }
      row.append(actions);
      return row;
    });
    usersTable.replaceChildren(...rows);
  };
  refreshUsers().catch((error) => {
    document.querySelector("#users-error").textContent = error.message;
  });
  window.setInterval(() => {
    refreshUsers().catch((error) => {
      document.querySelector("#users-error").textContent = error.message;
    });
  }, 15000);
}

const adminChatInbox = document.querySelector("#admin-chat-inbox");
if (adminChatInbox) {
  const csrf = adminChatInbox.dataset.csrf;
  const contactInbox = document.querySelector("#admin-contact-inbox");
  const error = document.querySelector("#admin-messages-error");
  let lastPayload = "";
  let loading = false;

  const renderChat = (messages) => {
    if (messages.length === 0) {
      const empty = document.createElement("p");
      empty.textContent = "لا توجد رسائل دعم بعد.";
      adminChatInbox.replaceChildren(empty);
      return;
    }

    const conversations = new Map();
    for (const message of messages) {
      if (!conversations.has(message.user_id)) conversations.set(message.user_id, []);
      conversations.get(message.user_id).push(message);
    }

    const threads = [...conversations.values()].sort((a, b) =>
      Number(b[b.length - 1].id) - Number(a[a.length - 1].id),
    );
    const fragment = document.createDocumentFragment();

    for (const thread of threads) {
      const latest = thread[thread.length - 1];
      const box = document.createElement("div");
      box.className = "box";

      const identity = document.createElement("p");
      const name = document.createElement("strong");
      name.textContent = latest.full_name;
      identity.append(name, document.createTextNode(` · ${latest.email}`));
      box.append(identity);

      const transcript = document.createElement("div");
      transcript.className = "chat";
      for (const message of thread) {
        const entry = document.createElement("div");
        entry.className = `msg${message.sender_role === "admin" ? " me" : ""}`;
        const sender = document.createElement("strong");
        sender.textContent = message.sender_role === "admin" ? "الإدارة: " : "الطالب: ";
        const body = document.createElement("span");
        body.textContent = message.message;
        entry.append(sender, body);
        transcript.append(entry);
      }
      box.append(transcript);

      const form = document.createElement("form");
      form.method = "post";
      form.action = "admin.php";
      form.className = "admin-form";
      for (const [field, value] of [
        ["csrf_token", csrf],
        ["action", "reply_chat"],
        ["user_id", latest.user_id],
      ]) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = field;
        input.value = value;
        form.append(input);
      }

      const label = document.createElement("label");
      label.textContent = "الرد على الطالب";
      const textarea = document.createElement("textarea");
      textarea.name = "message";
      textarea.maxLength = 2000;
      textarea.rows = 2;
      textarea.required = true;
      label.append(textarea);
      form.append(label);

      const button = document.createElement("button");
      button.className = "btn";
      button.type = "submit";
      button.textContent = "إرسال الرد";
      form.append(button);
      box.append(form);
      fragment.append(box);
    }

    adminChatInbox.replaceChildren(fragment);
  };

  const renderContactMessages = (messages) => {
    if (messages.length === 0) {
      const empty = document.createElement("p");
      empty.textContent = "لا توجد رسائل تواصل بعد.";
      contactInbox.replaceChildren(empty);
      return;
    }

    const fragment = document.createDocumentFragment();
    for (const message of messages) {
      const box = document.createElement("div");
      box.className = "box";

      const heading = document.createElement("p");
      const subject = document.createElement("strong");
      subject.textContent = message.subject;
      heading.append(subject, document.createTextNode(` · ${message.full_name} · ${message.email}`));
      box.append(heading);

      const body = document.createElement("p");
      body.textContent = message.message;
      body.style.whiteSpace = "pre-wrap";
      box.append(body);

      const replyForm = document.createElement("form");
      replyForm.method = "post";
      replyForm.action = "admin.php";
      replyForm.className = "admin-form";
      for (const [field, value] of [
        ["csrf_token", csrf],
        ["action", "reply_contact_message"],
        ["contact_message_id", message.id],
      ]) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = field;
        input.value = value;
        replyForm.append(input);
      }

      const label = document.createElement("label");
      label.textContent = "الرد على رسالة التواصل";
      const textarea = document.createElement("textarea");
      textarea.name = "message";
      textarea.maxLength = 2000;
      textarea.rows = 2;
      textarea.required = true;
      label.append(textarea);
      replyForm.append(label);

      const replyButton = document.createElement("button");
      replyButton.className = "btn";
      replyButton.type = "submit";
      replyButton.textContent = "إرسال الرد";
      replyForm.append(replyButton);
      box.append(replyForm);

      const deleteForm = document.createElement("form");
      deleteForm.method = "post";
      deleteForm.action = "admin.php";
      deleteForm.className = "inline-form";
      deleteForm.addEventListener("submit", (event) => {
        if (!window.confirm("حذف رسالة التواصل؟")) event.preventDefault();
      });
      for (const [field, value] of [
        ["csrf_token", csrf],
        ["action", "delete_contact_message"],
        ["message_id", message.id],
      ]) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = field;
        input.value = value;
        deleteForm.append(input);
      }
      const deleteButton = document.createElement("button");
      deleteButton.className = "btn o";
      deleteButton.type = "submit";
      deleteButton.textContent = "حذف الرسالة";
      deleteForm.append(deleteButton);
      box.append(deleteForm);
      fragment.append(box);
    }

    contactInbox.replaceChildren(fragment);
  };

  const refreshChat = async () => {
    if (loading) return;
    loading = true;
    try {
      const response = await fetch("admin_messages.php", {
        credentials: "same-origin",
        cache: "no-store",
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || "تعذر تحميل رسائل الدعم.");
      const signature = JSON.stringify([payload.messages, payload.contact_messages]);
      const editingMessage =
        adminChatInbox.contains(document.activeElement) ||
        contactInbox.contains(document.activeElement);
      if (signature !== lastPayload && !editingMessage) {
        lastPayload = signature;
        renderChat(payload.messages);
        renderContactMessages(payload.contact_messages);
      }
      error.textContent = "";
    } catch (exception) {
      error.textContent = exception.message || "تعذر تحميل رسائل الدعم.";
    } finally {
      loading = false;
    }
  };

  refreshChat();
  window.setInterval(refreshChat, 5000);
}
