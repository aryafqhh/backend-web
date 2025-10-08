require('dotenv').config();
const express = require('express');
const cors = require('express');
const bcrypt = require('bcrypt');
const jwt = require('jsonwebtoken');
const sqlite3 = require('sqlite3').verbose();
const multer = require('multer');
const path = require('path');
const fs = require('fs');

const app = express();
app.use(cors());
app.use(express.json());

// 1. serve static HTML (folder Anda ber-spasi)
app.use(express.static(path.join(__dirname, '../front end')));

// 2. serve uploaded files
app.use('/uploads', express.static('uploads'));

const upload = multer({ dest: 'uploads/', limits: { fileSize: 2e6 } });

const db = new sqlite3.Database('app.db');
db.serialize(() => {
  db.run(`CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE,
    password TEXT,
    name TEXT,
    avatar TEXT,
    role TEXT DEFAULT 'mahasiswa'
  )`);
  db.run(`CREATE TABLE IF NOT EXISTS tugas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    judul TEXT,
    deskripsi TEXT,
    deadline TEXT,
    createdBy INTEGER,
    FOREIGN KEY(createdBy) REFERENCES users(id)
  )`);
  db.run(`CREATE TABLE IF NOT EXISTS jawaban (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tugasId INTEGER,
    mahasiswaId INTEGER,
    filePath TEXT,
    uploadedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(tugasId) REFERENCES tugas(id),
    FOREIGN KEY(mahasiswaId) REFERENCES users(id)
  )`);
});

function auth(req, res, next) {
  const token = req.headers.authorization?.split(' ')[1];
  if (!token) return res.status(401).json({ msg: 'Token tidak ada' });
  try {
    req.user = jwt.verify(token, process.env.JWT_SECRET);
    next();
  } catch {
    res.status(401).json({ msg: 'Token salah' });
  }
}

// ---------- AUTH ----------
app.post('/api/register', async (req, res) => {
  const { email, password, name, role } = req.body;
  const hash = await bcrypt.hash(password, 10);
  db.run(
    'INSERT INTO users (email,password,name,role) VALUES (?,?,?,?)',
    [email, hash, name, role || 'mahasiswa'],
    function (err) {
      if (err) return res.status(400).json({ msg: 'Email sudah terdaftar' });
      res.json({ id: this.lastID });
    }
  );
});

app.post('/api/login', (req, res) => {
  const { email, password } = req.body;
  db.get('SELECT * FROM users WHERE email=?', [email], async (err, user) => {
    if (!user || !(await bcrypt.compare(password, user.password)))
      return res.status(401).json({ msg: 'Email atau password salah' });
    const token = jwt.sign({ id: user.id, role: user.role }, process.env.JWT_SECRET, { expiresIn: '7d' });
    res.json({ token, user: { id: user.id, name: user.name, avatar: user.avatar, role: user.role } });
  });
});

// ---------- PROFIL ----------
app.get('/api/me', auth, (req, res) => {
  db.get('SELECT id,name,avatar,role FROM users WHERE id=?', [req.user.id], (err, row) => {
    res.json(row);
  });
});

app.post('/api/avatar', auth, upload.single('avatar'), (req, res) => {
  const ext = path.extname(req.file.originalname);
  const newName = req.user.id + ext;
  const newPath = path.join('uploads', newName);
  fs.renameSync(req.file.path, newPath);
  db.run('UPDATE users SET avatar=? WHERE id=?', [`/uploads/${newName}`, req.user.id]);
  res.json({ avatar: `/uploads/${newName}` });
});

// ---------- TUGAS ----------
app.post('/api/tugas', auth, (req, res) => {
  if (req.user.role !== 'dosen') return res.status(403).json({ msg: 'Hanya dosen' });
  const { judul, deskripsi, deadline } = req.body;
  db.run(
    'INSERT INTO tugas (judul,deskripsi,deadline,createdBy) VALUES (?,?,?,?)',
    [judul, deskripsi, deadline, req.user.id],
    function (err) {
      res.json({ id: this.lastID });
    }
  );
});

app.get('/api/tugas', auth, (_, res) => {
  db.all(`SELECT t.*, u.name as dosenName 
          FROM tugas t 
          JOIN users u ON t.createdBy = u.id`, (err, rows) => res.json(rows));
});

// ---------- JAWABAN ----------
app.post('/api/tugas/:id/jawaban', auth, upload.single('file'), (req, res) => {
  if (req.user.role !== 'mahasiswa') return res.status(403).json({ msg: 'Hanya mahasiswa' });
  const tugasId = req.params.id;
  const ext = path.extname(req.file.originalname);
  const newName = `${req.user.id}_tugas${tugasId}${ext}`;
  const newPath = path.join('uploads', newName);
  fs.renameSync(req.file.path, newPath);
  db.run(
    'INSERT INTO jawaban (tugasId,mahasiswaId,filePath) VALUES (?,?,?)',
    [tugasId, req.user.id, `/uploads/${newName}`],
    function (err) {
      res.json({ id: this.lastID, filePath: `/uploads/${newName}` });
    }
  );
});

const PORT = process.env.PORT || 3030;
app.listen(PORT, () =>
  console.log(`🚀 Back-end jalan di http://localhost:${PORT}`)
);