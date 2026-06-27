import { useState, useEffect } from 'react';
import axios from 'axios';

function App() {
  const [auctions, setAuctions] = useState([]);

  // 2. Gọi API ngay khi web vừa load xong
  useEffect(() => {
    axios.get('http://localhost:8000/backend/controllers/get_auctions.php')
      .then((response) => {
        if (response.data.success) {
          setAuctions(response.data.data);
        }
      })
      .catch((error) => {
        console.error("Lỗi văng miểng rồi:", error);
      });
  }, []); 

  // 3. Vẽ giao diện (Render)
  return (
    <div style={{ padding: '20px', fontFamily: 'sans-serif' }}>
      <h1>🔥 Sàn Đấu Giá Trực Tuyến Phenikaa 🔥</h1>
      
      <div style={{ display: 'grid', gap: '20px' }}>
        {/* vòng lặp map để duyệt qua từng món đồ và in ra màn hình */}
        {auctions.map((item) => (
          <div 
            key={item.auction_id} 
            style={{ border: '1px solid #777', padding: '15px', borderRadius: '8px' }}
          >
            <h2>{item.asset_name}</h2>
            <p><i>{item.description}</i></p>
            <p>💰 Giá khởi điểm: {item.start_price} VNĐ</p>
            <p>🚀 Giá hiện tại: <b style={{ color: 'red' }}>{item.current_price} VNĐ</b></p>
            <p>⏰ Kết thúc: {item.end_time}</p>
            
            <button style={{ padding: '10px 20px', background: '#007bff', color: 'white', border: 'none', borderRadius: '5px', cursor: 'pointer' }}>
              Bỏ giá ngay
            </button>
          </div>
        ))}
      </div>
    </div>
  );
}

export default App;