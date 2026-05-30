/**
 * Voice Assistant for Daily Expense Tracker
 * Improved Version with Smart Silence Detection and Robust Parsing
 */

let recognition;
let isListening = false;
let autoRestart = true;
let accumulatedTranscript = '';
let processTimer = null;

// 1. Initialize Speech Recognition Safely
try {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (SpeechRecognition) {
        recognition = new SpeechRecognition();
        recognition.lang = 'en-IN';
        recognition.continuous = true;
        recognition.interimResults = true;
    }
} catch (e) {
    console.error("Speech Recognition initialization failed:", e);
}

const synth = window.speechSynthesis;

const numberWords = {
    'zero': 0, 'one': 1, 'two': 2, 'three': 3, 'four': 4, 'five': 5, 'six': 6, 'seven': 7, 'eight': 8, 'nine': 9, 'ten': 10,
    'eleven': 11, 'twelve': 12, 'thirteen': 13, 'fourteen': 14, 'fifteen': 15, 'sixteen': 16, 'seventeen': 17, 'eighteen': 18, 'nineteen': 19,
    'twenty': 20, 'thirty': 30, 'forty': 40, 'fifty': 50, 'sixty': 60, 'seventy': 70, 'eighty': 80, 'ninety': 90,
    'hundred': 100, 'thousand': 1000, 'lakh': 100000, 'crore': 10000000
};

const keywords = {
    expense: ['expense', 'spent', 'spending', 'gave', 'poiduchu', 'selavu', 'koduthen', 'bill', 'shopping', 'food', 'travel', 'bought', 'purchased', 'paid', 'cost', 'spend', 'payment', 'vangiye', 'thanthen', 'negative', 'minus', 'out', 'withdrawal'],
    income: ['income', 'received', 'receiving', 'vandhudhu', 'varumanam', 'sambalam', 'salary', 'profit', 'freelance', 'credited', 'earned', 'got', 'plus', 'add', 'adding', 'deposit', 'cash', 'kidaichudhu', 'vanthathu', 'in', 'credited'],
    categories: {
        'Food': ['food', 'unavu', 'sapadu', 'hotel', 'lunch', 'dinner', 'breakfast', 'tea', 'coffee', 'snacks', 'eat', 'eating', 'grocery', 'vegetables', 'milk', 'restaurant', 'biryani', 'swiggy', 'zomato', 'chicken', 'fruit'],
        'Travel': ['travel', 'payanam', 'bus', 'train', 'petrol', 'bike', 'auto', 'uber', 'ola', 'diesel', 'fuel', 'gas', 'flight', 'ticket', 'metro', 'parking'],
        'Bills': ['bill', 'bills', 'current', 'eb', 'recharge', 'wifi', 'rent', 'electricity', 'water', 'gas', 'maintenance', 'tax', 'insurance'],
        'Shopping': ['shopping', 'dress', 'cloth', 'amazon', 'flipkart', 'purchase', 'shirt', 'pants', 'gift', 'clothes', 'mobile', 'electronics', 'laptop', 'watch'],
        'Salary': ['salary', 'sambalam', 'pay', 'monthly', 'wage', 'stipend', 'bonus'],
        'Freelance': ['freelance', 'project', 'client', 'part time', 'gig', 'upwork', 'fiverr'],
        'Business': ['business', 'shop', 'sale', 'customer', 'profit', 'revenue', 'order']
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const voiceBtn = document.getElementById('voiceBtn');
    const overlay = document.getElementById('voiceAssistantOverlay');
    const interimDisplay = document.getElementById('interimTranscript');
    const finalDisplay = document.getElementById('finalTranscript');
    const statusDisplay = document.getElementById('assistantStatus');

    if (!voiceBtn || !overlay) return;

    voiceBtn.addEventListener('click', () => {
        if (!recognition) {
            alert("Speech recognition not supported in this browser. Please use Chrome.");
            return;
        }
        if (isListening) {
            stopAssistant();
        } else {
            startAssistant();
        }
    });

    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) stopAssistant();
    });

    function startAssistant() {
        overlay.classList.add('active');
        statusDisplay.innerText = "Listening...";
        statusDisplay.style.color = "var(--accent-color)";
        finalDisplay.innerText = "Speak your transaction details...";
        interimDisplay.innerText = "";
        accumulatedTranscript = '';
        
        isListening = true;
        autoRestart = true;
        
        try {
            recognition.start();
            speak("I'm listening.");
        } catch (e) {
            console.warn("Recognition already started:", e);
        }
    }

    function stopAssistant() {
        isListening = false;
        autoRestart = false;
        overlay.classList.remove('active');
        if (processTimer) clearTimeout(processTimer);
        try {
            recognition.stop();
        } catch (e) {}
    }

    if (recognition) {
        recognition.onstart = () => {
            statusDisplay.innerText = "Listening...";
        };

        recognition.onresult = (event) => {
            let interimTranscript = '';
            for (let i = event.resultIndex; i < event.results.length; ++i) {
                if (event.results[i].isFinal) {
                    const text = event.results[i][0].transcript.toLowerCase();
                    accumulatedTranscript += text + ' ';
                    finalDisplay.innerText = `"${accumulatedTranscript.trim()}"`;
                    
                    // Smart Delay: Wait for 1.5 seconds of silence before processing
                    // This allows the user to finish their full thought
                    if (processTimer) clearTimeout(processTimer);
                    
                    const result = parseCommand(accumulatedTranscript.trim());
                    if (result) {
                        statusDisplay.innerText = "Waiting for you to finish...";
                        processTimer = setTimeout(() => {
                            processCommandResult(result, accumulatedTranscript.trim());
                        }, 1500); 
                    }
                } else {
                    interimTranscript += event.results[i][0].transcript;
                    // Reset timer if user is still speaking
                    if (processTimer) clearTimeout(processTimer);
                }
            }
            if (interimTranscript) interimDisplay.innerText = interimTranscript;
        };

        recognition.onerror = (event) => {
            console.error("Speech Recognition Error:", event.error);
            if (event.error === 'no-speech') {
                statusDisplay.innerText = "Still listening...";
                return;
            }
            if (event.error === 'not-allowed') {
                alert("Microphone access denied. Please allow it in browser settings.");
                stopAssistant();
            } else {
                statusDisplay.innerText = "Error: " + event.error;
            }
        };

        recognition.onend = () => {
            if (isListening && autoRestart) {
                try { recognition.start(); } catch (e) {}
            }
        };
    }

    function processCommandResult(result, fullText) {
        if (!isListening) return; // Prevent double processing

        statusDisplay.innerText = "Processing...";
        statusDisplay.style.color = "var(--success-color)";
        
        const { amount, type, category } = result;
        const encodedText = encodeURIComponent(fullText);
        const redirectUrl = type === 'income' 
            ? `add_income.php?amount=${amount}&category=${category}&description=${encodedText}&voice=1`
            : `add_expense.php?amount=${amount}&category=${category}&note=${encodedText}&voice=1`;

        speak(`Processing ${amount} ${type}.`);
        autoRestart = false;
        isListening = false;
        
        setTimeout(() => {
            window.location.href = redirectUrl;
        }, 800);
    }

    function parseCommand(text) {
        const amount = parseAmount(text);
        if (!amount) return null;

        let type = 'expense';
        for (const kw of keywords.income) {
            const regex = new RegExp(`\\b${kw}\\b`, 'i');
            if (regex.test(text)) {
                type = 'income';
                break;
            }
        }

        let category = 'Others';
        let foundCategory = false;
        for (const [cat, synonyms] of Object.entries(keywords.categories)) {
            for (const s of synonyms) {
                const regex = new RegExp(`\\b${s}\\b`, 'i');
                if (regex.test(text)) {
                    category = cat;
                    foundCategory = true;
                    break;
                }
            }
            if (foundCategory) break;
        }

        return { amount, type, category };
    }

    function parseAmount(text) {
        const cleanText = text.replace(/,/g, '').replace(/\s+/g, ' ');
        const digitMatch = cleanText.match(/\d+/);
        
        if (digitMatch) {
            let val = parseInt(digitMatch[0]);
            if (cleanText.includes('lakh') || cleanText.includes('lac')) val *= 100000;
            else if (cleanText.includes('thousand') || cleanText.includes(' th') || cleanText.endsWith('k')) val *= 1000;
            else if (cleanText.includes('hundred')) val *= 100;
            else if (cleanText.includes('crore')) val *= 10000000;
            return val;
        }

        const words = cleanText.replace(/[^a-zA-Z\s]/g, '').split(/\s+/);
        let currentTotal = 0;
        let grandTotal = 0;

        for (let word of words) {
            if (numberWords[word] !== undefined) {
                let n = numberWords[word];
                if (n === 100) currentTotal = (currentTotal === 0 ? 1 : currentTotal) * 100;
                else if (n === 1000 || n === 100000 || n === 10000000) {
                    grandTotal += (currentTotal === 0 ? 1 : currentTotal) * n;
                    currentTotal = 0;
                } else currentTotal += n;
            }
        }
        grandTotal += currentTotal;
        return grandTotal > 0 ? grandTotal : null;
    }

    function speak(text) {
        if (!synth) return;
        synth.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        synth.speak(utter);
    }
});
