from ultralytics import YOLO
import supervision as sv

class VehicleDetector:

    def __init__(self, model_path="yolo11m.pt"):
        import torch
        import numpy as np
        self.model = YOLO(model_path)
        self.use_fp16 = torch.cuda.is_available()
        
        if self.use_fp16:
            self.model.to('cuda:0')
            device_used = 'CUDA (FP16)'
        else:
            device_used = 'CPU'
            
        print(f"\n==============================================")
        print(f"🚀 [INFO] YOLO Model berjalan di: {device_used}")
        print(f"==============================================\n")

        # Warmup once on startup to prevent first-frame inference lag
        try:
            dummy = np.zeros((450, 800, 3), dtype=np.uint8)
            self.detect(dummy)
        except Exception:
            pass

    def detect(self, frame):
        kwargs = {
            "conf": 0.30,
            "verbose": False,
        }
        if self.use_fp16:
            kwargs["quantize"] = "fp16"

        results = self.model(frame, **kwargs)[0]

        detections = sv.Detections.from_ultralytics(results)

        allowed = [2, 3, 5, 7]

        mask = [cid in allowed for cid in detections.class_id]

        detections = detections[mask]

        return detections, results