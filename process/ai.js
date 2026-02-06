document.querySelector("aiForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    const title = document.querySelector("input[name='input']").value;
    const message = document.querySelector("textarea[name='message']").value;
    const aiBox = document.querySelector("textarea[name='aiResponse']");

    aiBox.value = "Mei is listening…";

    const res = await fetch("./process/ai_api.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ title, message })
    });

    const data = await res.json();
    aiBox.value = data.response;
});
